<?php // app/Http/Controllers/ServiceRegistryController.php

namespace App\Http\Controllers;

use App\Models\ServiceInstance;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Services\LoadBalancer;
use App\Services\CircuitBreaker;

class ServiceRegistryController extends Controller
{
    protected $loadBalancer;
    protected $circuitBreaker;

    public function __construct(LoadBalancer $loadBalancer, CircuitBreaker $circuitBreaker)
    {
        $this->loadBalancer = $loadBalancer;
        $this->circuitBreaker = $circuitBreaker;
    }

    /**
     * Register a new service instance
     * POST /api/gateway/register
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'provider_key' => 'required|string|unique:service_instances,provider_key',
            'base_url'     => 'required|url',
            'enabled'      => 'sometimes|boolean'
        ]);

        ServiceInstance::create($validated);

        // Refresh the load balancer to include the new service
        $this->loadBalancer->refresh();

        return response()->json(['message' => 'Service registered'], Response::HTTP_CREATED);
    }

    /**
     * Deregister a service instance
     * DELETE /api/gateway/deregister/{provider_key}
     */
    public function deregister(string $provider_key)
    {
        $instance = ServiceInstance::where('provider_key', $provider_key)->firstOrFail();
        
        // Reset circuit breaker for this provider when deregistering
        $this->circuitBreaker->reset($provider_key);
        
        $instance->delete();

        // Refresh the load balancer to remove the service
        $this->loadBalancer->refresh();

        return response()->json(['message' => 'Service deregistered']);
    }

    /**
     * List all registered services
     * GET /api/gateway/services
     */
    public function index()
    {
        $services = ServiceInstance::all();
        
        return response()->json($services);
    }

    /**
     * Get a specific service instance by provider key
     * GET /api/gateway/services/{provider_key}
     */
    public function show(string $provider_key)
    {
        $service = ServiceInstance::where('provider_key', $provider_key)->firstOrFail();
        
        return response()->json($service);
    }

    /**
     * Update a service instance
     * PUT/PATCH /api/gateway/services/{provider_key}
     */
    public function update(Request $request, string $provider_key)
    {
        $instance = ServiceInstance::where('provider_key', $provider_key)->firstOrFail();
        
        $validated = $request->validate([
            'base_url' => 'sometimes|required|url',
            'enabled'  => 'sometimes|required|boolean'
        ]);

        $instance->update($validated);

        // If enabled status changed, refresh the load balancer
        if ($request->has('enabled')) {
            $this->loadBalancer->refresh();
            
            // Reset circuit breaker if service is being re-enabled
            if ($request->input('enabled') === true) {
                $this->circuitBreaker->reset($provider_key);
            }
        }

        return response()->json(['message' => 'Service updated', 'service' => $instance]);
    }

    /**
     * Enable a service instance
     * POST /api/gateway/services/{provider_key}/enable
     */
    public function enable(string $provider_key)
    {
        $instance = ServiceInstance::where('provider_key', $provider_key)->firstOrFail();
        
        if (!$instance->enabled) {
            $instance->update(['enabled' => true]);
            
            // Refresh load balancer and reset circuit breaker
            $this->loadBalancer->refresh();
            $this->circuitBreaker->reset($provider_key);
        }

        return response()->json(['message' => 'Service enabled']);
    }

    /**
     * Disable a service instance
     * POST /api/gateway/services/{provider_key}/disable
     */
    public function disable(string $provider_key)
    {
        $instance = ServiceInstance::where('provider_key', $provider_key)->firstOrFail();
        
        if ($instance->enabled) {
            $instance->update(['enabled' => false]);
            
            // Refresh load balancer and trip circuit breaker for safety
            $this->loadBalancer->refresh();
            $this->circuitBreaker->trip($provider_key);
        }

        return response()->json(['message' => 'Service disabled']);
    }

    /**
     * Manually reset circuit breaker for a service
     * POST /api/gateway/services/{provider_key}/reset-circuit
     */
    public function resetCircuit(string $provider_key)
    {
        $instance = ServiceInstance::where('provider_key', $provider_key)->firstOrFail();
        
        $this->circuitBreaker->reset($provider_key);

        return response()->json(['message' => 'Circuit breaker reset']);
    }
}
