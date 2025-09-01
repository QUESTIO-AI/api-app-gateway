<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use App\Services\LoadBalancer;
use App\Services\CircuitBreaker;
use Illuminate\Config\Repository as Config;

class GatewayProxyMiddleware
{
    protected $loadBalancer;
    protected $circuitBreaker;
    protected $config;
    
    public function __construct(
        LoadBalancer $loadBalancer, 
        CircuitBreaker $circuitBreaker,
        Config $config
    ) {
        $this->loadBalancer = $loadBalancer;
        $this->circuitBreaker = $circuitBreaker;
        $this->config = $config;
    }
    
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get the provider key from request headers or route parameters
        $providerKey = $request->header('X-Provider-Key') ?: $request->route('provider_key');
        
        if (!$providerKey) {
            return response()->json(['error' => 'Provider key is required'], 400);
        }
        
        // Check if the circuit is tripped
        if ($this->circuitBreaker->isTripped($providerKey)) {
            return response()->json([
                'error' => 'Service temporarily unavailable',
                'message' => 'The service is currently undergoing maintenance or experiencing issues. Please try again later.'
            ], 503);
        }
        
        // Get the next available service instance
        $instance = $this->loadBalancer->next();
        
        if (!$instance) {
            return response()->json(['error' => 'No service instances available'], 502);
        }
        
        // Try to forward the request with retries
        $response = null;
        $maxAttempts = $this->config->get('gateway.retry.max_attempts', 3);
        $delayMs = $this->config->get('gateway.retry.delay_ms', 200);
        
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                // Create a new Guzzle client
                $client = new Client([
                    'timeout' => 30,
                    'connect_timeout' => 10,
                ]);
                
                // Prepare the request to forward
                $method = $request->method();
                
                // Remove the gateway prefix from the path if it exists
                $gatewayPrefix = 'api'; // No leading slash since path() doesn't include it
                $path = $request->path();
                
                if (str_starts_with($path, $gatewayPrefix)) {
                    $path = substr($path, strlen($gatewayPrefix));
                }
                
                $url = rtrim($instance->base_url, '/') . '/' . ltrim($path, '/');
                
                // Get request body and headers
                $body = $request->getContent();
                $headers = $this->getForwardableHeaders($request);
                
                Log::info("Proxying request", [
                    'method' => $method,
                    'url' => $url,
                    'provider_key' => $providerKey,
                    'attempt' => $attempt
                ]);
                
                // Make the request to the backend service
                $response = $client->request($method, $url, [
                    'headers' => $headers,
                    'body' => $body,
                ]);
                
                // If we got a successful response, record success and break the retry loop
                if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 500) {
                    $this->circuitBreaker->recordSuccess($providerKey);
                    return new Response(
                        $response->getBody(),
                        $response->getStatusCode(),
                        $response->getHeaders()
                    );
                }
                
            } catch (RequestException $e) {
                // Handle Guzzle-specific exceptions
                Log::warning("Proxy request failed", [
                    'url' => $e->getRequest()->getUri(),
                    'provider_key' => $providerKey,
                    'attempt' => $attempt,
                    'error' => $e->getMessage()
                ]);
                
                // If this was the last attempt, break out of the loop
                if ($attempt === $maxAttempts) {
                    break;
                }
                
                // Wait before retrying (exponential backoff could be implemented here)
                usleep($delayMs * 1000);
            } catch (\Exception $e) {
                Log::error("Unexpected error during proxy", [
                    'url' => $request->url(),
                    'provider_key' => $providerKey,
                    'attempt' => $attempt,
                    'error' => $e->getMessage()
                ]);
                
                // If this was the last attempt, break out of the loop
                if ($attempt === $maxAttempts) {
                    break;
                }
            }
        }
        
        // If we get here, all attempts failed
        Log::error("All proxy attempts failed", [
            'provider_key' => $providerKey,
            'url' => $request->url()
        ]);
        
        // Record the failure in circuit breaker
        $this->circuitBreaker->recordFailure($providerKey);
        
        // Return a generic error response
        return response()->json([
            'error' => 'Service unavailable',
            'message' => 'Unable to connect to the service after multiple attempts. Please try again later.'
        ], 503);
    }
    
    /**
     * Get headers that should be forwarded to the backend service
     */
    private function getForwardableHeaders(Request $request): array
    {
        // Headers we want to forward, but modify them if needed
        $forwardable = [
            'accept',
            'accept-encoding',
            'content-type',
            'content-length',
            'authorization',
            'cache-control',
            'pragma',
            'user-agent',
        ];
        
        $headers = [];
        foreach ($forwardable as $header) {
            if ($request->hasHeader($header)) {
                $headers[$header] = $request->header($header);
            }
        }
        
        // Add the provider key header for backend services
        $providerKey = $request->header('X-Provider-Key');
        if ($providerKey) {
            $headers['X-Provider-Key'] = $providerKey;
        }
        
        return $headers;
    }
}
