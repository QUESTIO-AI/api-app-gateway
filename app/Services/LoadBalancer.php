<?php // app/Services/LoadBalancer.php

namespace App\Services;

use App\Models\ServiceInstance;
use Illuminate\Support\Collection;

class LoadBalancer
{
    protected Collection $instances;
    protected int $pointer = 0;

    public function __construct()
    {
        $this->refresh();
    }

    /** Reload enabled instances from DB */
    public function refresh(): void
    {
        $this->instances = ServiceInstance::where('enabled', true)->get();
    }

    /** Simple round‑robin selector */
    public function next(): ?ServiceInstance
    {
        if ($this->instances->isEmpty()) {
            return null;
        }

        $instance = $this->instances[$this->pointer];
        $this->pointer = ($this->pointer + 1) % $this->instances->count();

        return $instance;
    }
}