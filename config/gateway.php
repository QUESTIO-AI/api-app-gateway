<?php // config/gateway.php

return [

    // Load‑balancing strategy (round_robin, random)
    'balancer' => env('GATEWAY_BALANCER', 'round_robin'),

    // Circuit‑breaker settings
    'circuit_breaker' => [
        'failure_threshold' => env('GATEWAY_CB_FAILURES', 5),   // failures before opening
        'retry_timeout'     => env('GATEWAY_CB_TIMEOUT', 60),   // seconds to stay open
    ],

    // Retry settings for outgoing requests
    'retry' => [
        'max_attempts' => env('GATEWAY_RETRY_ATTEMPTS', 3),
        'delay_ms'     => env('GATEWAY_RETRY_DELAY_MS', 200),
    ],

    // Rate‑limit per provider (requests per minute)
    'rate_limit' => [
        'max_requests' => env('GATEWAY_RATE_LIMIT', 120),
        'decay_minutes'=> 1,
    ],
];