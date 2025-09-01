<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Config\Repository as Config;

class CircuitBreaker
{
    protected $config;
    
    public function __construct(Config $config)
    {
        $this->config = $config;
    }
    
    /**
     * Check if the circuit is open (tripped)
     */
    public function isTripped(string $providerKey): bool
    {
        $cacheKey = "circuit_breaker_{$providerKey}";
        
        return Cache::has($cacheKey);
    }
    
    /**
     * Record a failure and potentially trip the circuit
     */
    public function recordFailure(string $providerKey): void
    {
        $failureThreshold = $this->config->get('gateway.circuit_breaker.failure_threshold', 5);
        $cachePrefix = "circuit_failures_{$providerKey}";
        
        // Increment failure count
        $failureCount = Cache::increment($cachePrefix, 1);
        
        if ($failureCount >= $failureThreshold) {
            // Trip the circuit breaker
            $this->trip($providerKey);
            
            // Reset the failure counter
            Cache::forget($cachePrefix);
        }
    }
    
    /**
     * Record a success and potentially reset the circuit
     */
    public function recordSuccess(string $providerKey): void
    {
        $cachePrefix = "circuit_failures_{$providerKey}";
        
        // Reset any existing failures
        Cache::forget($cachePrefix);
        
        // If circuit is tripped, allow it to be tested again (half-open state)
        if ($this->isTripped($providerKey)) {
            Cache::put("half_open_test_{$providerKey}", true, 1);
        }
    }
    
    /**
     * Manually trip the circuit breaker
     */
    public function trip(string $providerKey): void
    {
        $timeout = $this->config->get('gateway.circuit_breaker.retry_timeout', 60);
        
        Cache::put("circuit_breaker_{$providerKey}", true, now()->addSeconds($timeout));
    }
    
    /**
     * Reset the circuit breaker
     */
    public function reset(string $providerKey): void
    {
        $cachePrefix = "circuit_failures_{$providerKey}";
        
        Cache::forget("circuit_breaker_{$providerKey}");
        Cache::forget($cachePrefix);
        Cache::forget("half_open_test_{$providerKey}");
    }
    
    /**
     * Check if the circuit is in half-open state (ready for testing)
     */
    public function isHalfOpen(string $providerKey): bool
    {
        return Cache::has("half_open_test_{$providerKey}") && !$this->isTripped($providerKey);
    }
}
