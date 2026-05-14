# 🔒 API Error Handling & Recovery Strategies

## 1. Error Classification

### 1.1 Error Hierarchy
```
┌─────────────────────────┐
│   All Exceptions        │
└───────────┬─────────────┘
            │
    ┌───────┴────────┬──────────────┬──────────────┐
    │                │              │              │
    ▼                ▼              ▼              ▼
 Transient      Quota          Validation      System
 (Retry)        (Wait)         (Log & Alert)   (Fallback)
    │                │              │              │
    ├─ Timeout       ├─ Quota       ├─ Invalid     ├─ Server error
    ├─ Network       │   Exceeded   │   input      ├─ DB down
    └─ Rate Limit    └─ Key Expired └─ Auth fail   └─ Out of memory
```

---

## 2. Transient Errors (Retry Strategy)

### 2.1 Exponential Backoff
```php
class RetryWithBackoff
{
    public function execute(Closure $callback, int $maxAttempts = 3)
    {
        $baseDelay = 1;  // Start with 1 second

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return $callback();

            } catch (TransientException $e) {
                if ($attempt === $maxAttempts) {
                    throw $e;
                }

                // Exponential: 1s, 2s, 4s, 8s...
                $delay = $baseDelay * (2 ** ($attempt - 1));

                // Add jitter to prevent thundering herd
                $jitter = rand(0, 1000) / 1000;
                $delay += $jitter;

                Log::warning("Retry attempt {$attempt}/{$maxAttempts}, waiting {$delay}s", [
                    'error' => $e->getMessage(),
                ]);

                sleep($delay);
            }
        }
    }
}

// Usage
$result = app(RetryWithBackoff::class)->execute(
    callback: fn () => app(GeminiService::class)->generate($prompt),
    maxAttempts: 3
);
```

### 2.2 Jitter & Throttling
```php
// Avoid thundering herd when multiple requests retry simultaneously
$delay = $baseDelay * (2 ** ($attempt - 1));
$delay += rand(0, 1000) / 1000;  // Add random jitter
$delay = min($delay, 60);  // Cap at 60 seconds

usleep($delay * 1000000);  // Sleep
```

---

## 3. Quota Errors (Gated Strategy)

### 3.1 Quota Exceeded Handler
```php
class QuotaExceededHandler
{
    public function handle(Exception $e, GeminiApiKey $key): void
    {
        // 1. Mark key as expired
        $key->update([
            'status' => 'expired',
            'last_error' => $e->getMessage(),
        ]);

        // 2. Try next key
        $nextKey = app(GeminiKeyManager::class)->getNextAvailableKey();

        if (!$nextKey) {
            // 3. No keys available - trigger fallback
            $this->triggerFallback();
        }
    }

    private function triggerFallback(): void
    {
        // Switch to manual-mode
        Config::set('nexussoul.request_mode', 'manual');

        // Pause tasks
        AgentTask::where('status', 'processing')
            ->update(['is_paused' => true]);

        // Alert admin
        Notification::sendAdminAlert(
            'All API keys exhausted. System in manual mode.'
        );
    }
}
```

---

## 4. Validation Errors (Input Sanitization)

### 4.1 Request Validation
```php
class StoreMessageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'phone_number' => 'required|string|regex:/^\d{10,15}$/',
            'body' => 'required|string|max:4096',
            'type' => 'required|in:text,image,document',
        ];
    }

    public function failedValidation(Validator $validator)
    {
        throw new ValidationException($validator);
    }
}

// In controller
public function store(StoreMessageRequest $request)
{
    $message = Message::create($request->validated());
    return response()->json($message, 201);
}
```

### 4.2 Data Sanitization
```php
class SanitizeInput
{
    public function sanitize(string $input, string $type = 'text'): string
    {
        return match ($type) {
            'text' => $this->sanitizeText($input),
            'phone' => $this->sanitizePhone($input),
            'email' => $this->sanitizeEmail($input),
            default => strip_tags($input),
        };
    }

    private function sanitizeText(string $text): string
    {
        // Remove HTML/script tags
        $text = strip_tags($text);

        // Limit length
        $text = substr($text, 0, 4096);

        // Remove control characters
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);

        return trim($text);
    }
}
```

---

## 5. System Errors (Fallback Services)

### 5.1 Circuit Breaker Pattern
```php
class CircuitBreaker
{
    private const FAILURE_THRESHOLD = 5;
    private const RECOVERY_TIMEOUT = 60;

    public function execute(string $service, Closure $callback)
    {
        $state = Cache::get("circuit.{$service}", 'closed');

        match ($state) {
            // Normal operation
            'closed' => $this->executeClosed($service, $callback),

            // Stop trying, use fallback
            'open' => $this->executeFallback($service),

            // Try one request to see if recovered
            'half_open' => $this->executeHalfOpen($service, $callback),
        };
    }

    private function executeClosed(string $service, Closure $callback)
    {
        try {
            $result = $callback();

            // Success - reset failure count
            Cache::forget("failures.{$service}");

            return $result;

        } catch (Exception $e) {
            $failures = Cache::increment("failures.{$service}");

            if ($failures >= self::FAILURE_THRESHOLD) {
                // Open the circuit
                Cache::put("circuit.{$service}", 'open', self::RECOVERY_TIMEOUT);
            }

            throw $e;
        }
    }

    private function executeFallback(string $service)
    {
        // Use degraded service
        return match ($service) {
            'gemini_api' => $this->fallbackToManualMode(),
            'pinecone' => $this->returnCachedResult(),
            'database' => $this->returnReadReplica(),
            default => null,
        };
    }

    private function executeHalfOpen(string $service, Closure $callback)
    {
        try {
            $result = $callback();

            // Recovered! Close circuit
            Cache::put("circuit.{$service}", 'closed');

            return $result;

        } catch (Exception $e) {
            // Still failing, back to open
            Cache::put("circuit.{$service}", 'open', self::RECOVERY_TIMEOUT);
            throw $e;
        }
    }
}

// Usage
$result = app(CircuitBreaker::class)->execute('gemini_api', function () {
    return app(GeminiService::class)->generate($prompt);
});
```

### 5.2 Fallback Mechanisms
```php
class FallbackStrategies
{
    public function generateFallback(string $prompt, Contact $contact): string
    {
        // 1. Try template-based response
        if ($template = $this->findTemplate($prompt)) {
            return $template;
        }

        // 2. Return cached AI response
        if ($cached = Cache::get("response.{$contact->id}")) {
            return $cached;
        }

        // 3. Return generic response
        return "System temporarily in maintenance. Your message has been queued.";
    }

    public function handleDatabaseDown(): void
    {
        // Switch to read-only mode
        Config::set('database.write_enabled', false);

        // Redirect to replicas
        DB::setReadWriteConnections(
            read: 'replica',
            write: null  // No writes allowed
        );

        // Alert ops team
        Notification::sendCritical('Primary database down');
    }
}
```

---

## 6. Error Response Format

### 6.1 Standardized Error Response
```php
class ErrorResponse
{
    public static function json(
        Exception $e,
        int $statusCode = 500
    ) {
        return response()->json([
            'error' => [
                'code' => $e->getCode() ?: 'SYSTEM_ERROR',
                'message' => $e->getMessage(),
                'type' => class_basename($e),
                'timestamp' => now()->toIso8601String(),
                'request_id' => request()->header('X-Request-ID'),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null,
            ],
        ], $statusCode);
    }
}

// Usage
try {
    return $this->processMessage($message);
} catch (QuotaExceededException $e) {
    return ErrorResponse::json($e, 503);  // Service Unavailable
} catch (ValidationException $e) {
    return ErrorResponse::json($e, 422);  // Unprocessable Entity
} catch (Exception $e) {
    return ErrorResponse::json($e, 500);  // Internal Server Error
}
```

### 6.2 Error Code Registry
```php
enum ErrorCode: string
{
    // Transient
    case TIMEOUT = 'TIMEOUT';
    case NETWORK_ERROR = 'NETWORK_ERROR';
    case RATE_LIMIT = 'RATE_LIMIT';

    // Quota
    case QUOTA_EXCEEDED = 'QUOTA_EXCEEDED';
    case KEY_EXPIRED = 'KEY_EXPIRED';

    // Validation
    case INVALID_PHONE = 'INVALID_PHONE';
    case INVALID_INPUT = 'INVALID_INPUT';
    case MISSING_FIELD = 'MISSING_FIELD';

    // System
    case DATABASE_ERROR = 'DATABASE_ERROR';
    case VECTOR_DB_ERROR = 'VECTOR_DB_ERROR';
    case INTERNAL_ERROR = 'INTERNAL_ERROR';

    // Auth
    case UNAUTHORIZED = 'UNAUTHORIZED';
    case FORBIDDEN = 'FORBIDDEN';
}
```

---

## 7. Logging Errors

### 7.1 Comprehensive Error Logging
```php
class LogError
{
    public static function log(Exception $e, array $context = [])
    {
        $logData = [
            'exception' => class_basename($e),
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'timestamp' => now(),
            'request_id' => request()->header('X-Request-ID'),
            'user_id' => auth()->id(),
            'url' => request()->path(),
            'method' => request()->method(),
            ...$context,
        ];

        match ($e::class) {
            QuotaExceededException::class => Log::channel('gemini')->warning(
                'Quota exceeded',
                $logData
            ),

            DatabaseException::class => Log::channel('database')->critical(
                'Database error',
                $logData
            ),

            default => Log::error('Application error', $logData),
        };

        // Also log to mission registry for visibility
        MissionRegistry::create([
            'event_type' => 'ERROR',
            'message' => $e->getMessage(),
            'metadata' => $logData,
        ]);
    }
}
```

---

## 8. Error Handling Middleware

### 8.1 Global Error Handler
```php
class ErrorHandler extends ExceptionHandler
{
    public function render($request, Throwable $e)
    {
        // Log the error
        LogError::log($e);

        // Return appropriate response
        if ($request->expectsJson()) {
            return ErrorResponse::json($e, $this->getStatusCode($e));
        }

        return parent::render($request, $e);
    }

    private function getStatusCode(Throwable $e): int
    {
        return match (true) {
            $e instanceof ValidationException => 422,
            $e instanceof AuthenticationException => 401,
            $e instanceof AuthorizationException => 403,
            $e instanceof ModelNotFoundException => 404,
            $e instanceof QuotaExceededException => 503,
            $e instanceof TransientException => 503,
            default => 500,
        };
    }
}
```

### 8.2 Request/Response Logging
```php
class LogRequestResponse
{
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);

        $response = $next($request);

        $duration = (microtime(true) - $startTime) * 1000;

        // Log slow requests
        if ($duration > 5000) {
            Log::warning('Slow request', [
                'path' => $request->path(),
                'method' => $request->method(),
                'duration_ms' => round($duration, 2),
                'status' => $response->status(),
            ]);
        }

        return $response;
    }
}
```

---

## 9. Testing Error Scenarios

### 9.1 Error Simulation
```php
class ErrorSimulation extends Command
{
    public function handle()
    {
        // Simulate quota error
        throw new QuotaExceededException('Test quota exceeded');

        // Simulate timeout
        throw new TimeoutException('Request timed out');

        // Simulate validation error
        throw new ValidationException(validator: Validator::make([], []));
    }
}
```

---

## 10. Best Practices

1. **Always Retry Transient Errors**: Implement exponential backoff
2. **Handle Quota Gracefully**: Fall back to manual/degraded mode
3. **Validate Input**: Sanitize all user inputs
4. **Log Comprehensively**: Include context for debugging
5. **Use Circuit Breaker**: Prevent cascading failures
6. **Standardize Responses**: Consistent error format
7. **Monitor Error Rates**: Track and alert on spikes
8. **Test Failure Scenarios**: Regular failure mode testing

---

## 11. Error Response Codes

| Code | Meaning | Retry? | Status |
| :--- | :--- | :--- | :--- |
| TIMEOUT | Request timed out | Yes | 503 |
| NETWORK_ERROR | Network failure | Yes | 503 |
| RATE_LIMIT | Too many requests | Yes (after delay) | 429 |
| QUOTA_EXCEEDED | API quota hit | No (fallback) | 503 |
| INVALID_INPUT | Bad request data | No | 422 |
| UNAUTHORIZED | Auth failed | No | 401 |
| DATABASE_ERROR | DB connection failed | Yes | 503 |
| INTERNAL_ERROR | Server error | No | 500 |
