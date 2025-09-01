<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TestGatewayController extends Controller
{
    /**
     * Health check endpoint for the gateway
     */
    public function health()
    {
        return response()->json([
            'status' => 'healthy',
            'message' => 'API Gateway is running',
            'timestamp' => now()->toISOString(),
        ]);
    }
    
    /**
     * Test service registry functionality
     */
    public function testServiceRegistry()
    {
        $services = \App\Models\ServiceInstance::all();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Service registry working',
            'service_count' => $services->count(),
            'services' => $services,
        ]);
    }
}
