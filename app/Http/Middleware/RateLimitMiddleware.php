<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Config\Repository as Config;

class RateLimitMiddleware
{
    protected $config;
    
    public function __construct(Config $config)
    {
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
        
        // Rate limiting configuration
        $maxRequests = $this->config->get('gateway.rate_limit.max_requests', 120);
        $decayMinutes = $this->config->get('gateway.rate_limit.decay_minutes', 1);
        
        // Create a unique cache key for this provider and IP combination
        $ipAddress = $request->ip();
        $cacheKey = "rate_limit_{$providerKey}_{$ipAddress}";
        
        // Get current request count
        $requestsCount = Cache::get($cacheKey, 0);
        
        if ($requestsCount >= $maxRequests) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'message' => "You have made too many requests. Try again after {$decayMinutes} minute(s)."
            ], 429);
        }
        
        // Increment the request count
        if ($requestsCount === 0) {
            Cache::put($cacheKey, 1, now()->addMinutes($decayMinutes));
        } else {
            Cache::increment($cacheKey);
        }
        
        return $next($request);
    }
}
