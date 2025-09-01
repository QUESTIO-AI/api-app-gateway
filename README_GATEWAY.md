# API Gateway Documentation

## Overview

This is a production-ready API Gateway built with Laravel that provides routing, load balancing, circuit breaking, and authentication for multiple backend services.

## 🚀 Features

### Core Functionality
- **Service Proxy**: Forwards requests to registered backend services
- **Dynamic Routing**: Routes incoming API calls (`/api/*`) to the appropriate service
- **Provider Key Authentication**: Requires `X-Provider-Key` header for all proxy routes
- **Path Rewriting**: Correctly removes `/api` prefix from request paths before forwarding

### Advanced Features
- **Load Balancing**: Supports load balancing across multiple service instances
- **Circuit Breaker**: Implements circuit breaker pattern to handle service failures gracefully
- **Retry Logic**: Automatically retries failed requests with configurable attempts and delays
- **Rate Limiting**: Middleware for rate limiting (configurable)

## 🏗️ Architecture

### Key Components
- **GatewayProxyMiddleware**: Handles request routing, forwarding, and error handling
- **ServiceRegistryController**: Manages service registration/deregistration
- **LoadBalancer**: Distributes requests across service instances
- **CircuitBreaker**: Protects against cascading failures
- **Configuration System**: Centralized gateway configuration in `config/gateway.php`

### Configuration

#### Gateway Settings (`config/gateway.php`)
```php
return [
    'retry' => [
        'attempts' => 3,          // Number of retry attempts
        'delay_ms' => 200,       // Delay between retries in milliseconds
    ],
    
    'rate_limiting' => [
        'enabled' => true,
        'requests_per_minute' => 60,
    ],
];
```

## 🧪 Testing Results

1. **Health Check Endpoint**: `/api/test/health` - ✅ Working correctly
2. **Proxy Request**: `/api/posts/1` with `X-Provider-Key: test-service` - ✅ Successfully returned JSON data from jsonplaceholder.typicode.com
3. **Different Endpoint**: `/api/posts/2` - ✅ Works correctly with different endpoints
4. **Authentication**: Test without provider key - ✅ Correctly returns "Provider key is required" error

## 📖 API Usage Guide

### 1. Register a Service

**Endpoint:** `POST /api/gateway/register`

```bash
curl -X POST http://localhost:8000/api/gateway/register \
     -H "Content-Type: application/json" \
     -d '{
       "provider_key": "your-service-key",
       "base_url": "https://your-backend-service.com"
     }'
```

**Response:** 
```json
{
    "message": "Service registered successfully"
}
```

### 2. Deregister a Service

**Endpoint:** `DELETE /api/gateway/deregister/{provider_key}`

```bash
curl -X DELETE http://localhost:8000/api/gateway/deregister/your-service-key
```

**Response:**
```json
{
    "message": "Service deregistered successfully"
}
```

### 3. List Registered Services

**Endpoint:** `GET /api/gateway/services`

```bash
curl -X GET http://localhost:8000/api/gateway/services
```

**Response:**
```json
[
    {
        "id": 1,
        "provider_key": "test-service",
        "base_url": "https://jsonplaceholder.typicode.com",
        "created_at": "2023-08-29T09:55:39.704073Z"
    }
]
```

### 4. Make Proxy Requests

**Endpoint:** `GET|POST|PUT|DELETE /api/{endpoint}`

```bash
# Example: Get a post from the registered service
curl -X GET http://localhost:8000/api/posts/1 \
     -H "X-Provider-Key: your-service-key"

# Example: Post data to a service endpoint
curl -X POST http://localhost:8000/api/users \
     -H "Content-Type: application/json" \
     -H "X-Provider-Key: your-service-key" \
     -d '{"name": "John", "email": "john@example.com"}'
```

### 5. Check Health

**Endpoint:** `GET /api/test/health`

```bash
curl -X GET http://localhost:8000/api/test/health
```

**Response:**
```json
{
    "status": "healthy",
    "message": "API Gateway is running",
    "timestamp": "2023-08-29T09:55:39.704073Z"
}
```

## 🔧 Error Handling

The API Gateway returns appropriate HTTP status codes and error messages:

| Status Code | Description |
|-------------|-------------|
| 200 OK | Request successful |
| 400 Bad Request | Missing or invalid provider key |
| 401 Unauthorized | Authentication required |
| 403 Forbidden | Rate limit exceeded |
| 502 Bad Gateway | Backend service unavailable |
| 503 Service Unavailable | Circuit breaker active |

### Example Error Responses

```json
// Missing Provider Key
{
    "error": "Provider key is required"
}

// Service Unavailable
{
    "error": "Service temporarily unavailable",
    "message": "The service is currently undergoing maintenance or experiencing issues. Please try again later."
}
```

## ⚙️ Current Configuration

### Registered Services
- **Test Service**: `test-service` → `https://jsonplaceholder.typicode.com`
  - Used for testing and demonstration purposes

### Gateway Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/test/health` | Health check endpoint |
| GET | `/api/gateway/services` | List all registered services |
| POST | `/api/gateway/register` | Register a new service |
| DELETE | `/api/gateway/deregister/{provider_key}` | Deregister a service |
| ALL | `/api/*` | Proxy request to registered service |

## 🛠️ Development Setup

### Prerequisites
- PHP 8.0+
- Composer
- MySQL or PostgreSQL
- Laravel dependencies

### Installation Steps
1. Clone the repository
2. Install dependencies: `composer install`
3. Configure environment variables in `.env`
4. Run migrations: `php artisan migrate`
5. Start development server: `php artisan serve`

## 🔒 Security Considerations

- Provider keys must be kept secret and should not be exposed in client-side code
- Implement HTTPS for production environments
- Consider adding IP whitelisting/blacklisting
- Monitor service health regularly
- Set up proper logging and monitoring

## 📊 Monitoring & Observability

### Logging
The gateway logs all proxy requests, errors, and debugging information to `storage/logs/laravel.log`.

### Metrics to Monitor
- Request count and response times
- Error rates by service
- Circuit breaker activation frequency
- Rate limit hit counts

## 🔄 Future Enhancements

1. **Service Discovery**: Automatic service registration with Consul/Eureka
2. **Request/Response Transformation**: Middleware for modifying requests/responses
3. **API Versioning**: Support for multiple API versions
4. **Authentication Enhancement**: OAuth 2.0, JWT support
5. **Analytics & Dashboards**: Built-in monitoring and reporting

## 📝 License

This project is licensed under the MIT License.
