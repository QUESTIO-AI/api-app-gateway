<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ServiceRegistryController;
use App\Http\Middleware\GatewayProxyMiddleware;
use App\Http\Middleware\RateLimitMiddleware;
use App\Http\Controllers\TestGatewayController;

// Test Routes
Route::get('/test/health', [TestGatewayController::class, 'health']);
Route::get('/test/service-registry', [TestGatewayController::class, 'testServiceRegistry']);

// Service Registry Routes (no rate limiting for registry operations)
Route::post('gateway/register', [ServiceRegistryController::class, 'register']);
Route::delete('gateway/deregister/{provider_key}', [ServiceRegistryController::class, 'deregister']);
Route::get('gateway/services', [ServiceRegistryController::class, 'index']);
Route::get('gateway/services/{provider_key}', [ServiceRegistryController::class, 'show']);
Route::put('gateway/services/{provider_key}', [ServiceRegistryController::class, 'update']);
Route::patch('gateway/services/{provider_key}', [ServiceRegistryController::class, 'update']);
Route::post('gateway/services/{provider_key}/enable', [ServiceRegistryController::class, 'enable']);
Route::post('gateway/services/{provider_key}/disable', [ServiceRegistryController::class, 'disable']);
Route::post('gateway/services/{provider_key}/reset-circuit', [ServiceRegistryController::class, 'resetCircuit']);

// Gateway Proxy Route (catch-all route for proxying to backend services)
Route::middleware([GatewayProxyMiddleware::class, RateLimitMiddleware::class])->group(function () {
    // This will catch any request that starts with /api/ and forward it to the appropriate service
    Route::any('/{path}', function (Request $request) {
        // The actual proxying is handled by GatewayProxyMiddleware
        // We just need this route for Laravel to match against
    })->where('path', '.*');
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
