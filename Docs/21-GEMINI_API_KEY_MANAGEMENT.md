# 🔑 Gemini API Key Management & Quota Handling

## 1. Overview
NexusSoul implements a **Key Pool Management System** for Google Gemini API to ensure high availability, graceful degradation, and automatic failover when quota limits are exceeded. This system manages multiple API keys, monitors their usage, and rotates between them intelligently.

---

## 2. Architecture

### 2.1 Key Pool Configuration
The system maintains 10 API key slots in the `gemini_api_keys` table:

| Field | Type | Purpose |
| :--- | :--- | :--- |
| `slot` | Integer (1-10) | Unique slot identifier for the key |
| `api_key` | String (Encrypted) | The actual API key (stored encrypted at rest) |
| `status` | Enum | `active`, `expired`, `cooldown` |
| `total_tokens` | BigInt | Cumulative token usage for this key |
| `expired_at` | Timestamp | When the key hit quota/expiry limit |
| `last_error` | Text | Most recent error (quota, rate-limit, auth) |
| `last_used_at` | Timestamp | Timestamp of last successful call |
| `cooldown_until` | Timestamp | When the key can be retried (after rate-limit) |

### 2.2 Key Status States
```
┌─────────┐    ┌────────┐    ┌──────────┐
│ Active  │───>│ Error  │───>│ Cooldown │
└─────────┘    └────────┘    └──────────┘
   ↑                                  │
   └──────────────────────────────────┘
   (Retry after cooldown period)
```

**State Definitions:**
- **Active**: Currently usable, no quota/rate-limit errors
- **Expired**: Hit quota limit or permanent auth error, disabled
- **Cooldown**: Hit rate-limit, temporarily disabled, auto-retry scheduled

---

## 3. Key Rotation Logic

### 3.1 Selection Algorithm
When an API call is needed:

```php
// Pseudocode
1. Fetch all keys WHERE status = 'active'
2. Sort by total_tokens ASC (least-used first)
3. Return the key with lowest token usage
4. If no active key exists:
   - Check for 'cooldown' keys with expired cooldown_until
   - Transition them back to 'active'
   - If no keys available, trigger Emergency Mode (alert admin)
```

### 3.2 Quota Exceeded Handler
When a key hits "Quota Exceeded" error:

```php
1. Transition key.status = 'expired'
2. Log error to gemini_operation_logs
3. Fetch next available 'active' key
4. Retry the request with new key
5. If no active keys remain:
   - Pause all active agent tasks (is_paused = true)
   - Create admin alert: "All API keys hit quota"
   - Implement exponential backoff retry (20s, 40s, 60s)
   - Store pending requests in a queue for retry
```

### 3.3 Rate Limit Handler
When a key hits "Rate Limit Exceeded" error:

```php
1. Transition key.status = 'cooldown'
2. Extract retry_after from error response (usually 20-60 seconds)
3. Set cooldown_until = now() + retry_after
4. Log to gemini_operation_logs
5. Proceed with next available key
6. Schedule background job to transition back to 'active' after cooldown
```

---

## 4. GeminiKeyManager Class

### 4.1 Core Methods

#### `getNextAvailableKey()` → GeminiApiKey
Returns the next active key, or transitions a cooldown key if available.

```php
public function getNextAvailableKey(): ?GeminiApiKey
{
    // First try: active keys sorted by usage
    $activeKey = GeminiApiKey::where('status', 'active')
        ->orderBy('total_tokens', 'asc')
        ->first();

    if ($activeKey) {
        return $activeKey;
    }

    // Second try: cooldown keys with expired cooldown_until
    $readyKey = GeminiApiKey::where('status', 'cooldown')
        ->where('cooldown_until', '<=', now())
        ->first();

    if ($readyKey) {
        $readyKey->update(['status' => 'active']);
        return $readyKey;
    }

    return null; // Emergency Mode
}
```

#### `handleQuotaExceeded(GeminiApiKey $key, array $errorPayload)`
Marks key as expired and logs the error.

```php
public function handleQuotaExceeded(GeminiApiKey $key, array $errorPayload)
{
    $key->update([
        'status' => 'expired',
        'expired_at' => now(),
        'last_error' => json_encode($errorPayload),
    ]);

    GeminiOperationLog::create([
        'event_type' => 'QUOTA_EXCEEDED',
        'api_key_slot' => $key->slot,
        'message' => 'Key permanently expired due to quota',
        'metadata' => $errorPayload,
    ]);

    // Trigger emergency procedures
    if ($this->noActiveKeysRemain()) {
        $this->triggerEmergencyMode();
    }
}
```

#### `handleRateLimit(GeminiApiKey $key, array $errorPayload)`
Temporarily disables key with retry-after logic.

```php
public function handleRateLimit(GeminiApiKey $key, array $errorPayload)
{
    $retryAfter = $errorPayload['retry_after'] ?? 30; // seconds
    
    $key->update([
        'status' => 'cooldown',
        'cooldown_until' => now()->addSeconds($retryAfter),
        'last_error' => json_encode($errorPayload),
    ]);

    GeminiOperationLog::create([
        'event_type' => 'RATE_LIMIT_HIT',
        'api_key_slot' => $key->slot,
        'message' => "Rate limit, cooldown for {$retryAfter}s",
        'metadata' => ['retry_after' => $retryAfter],
    ]);

    // Schedule recovery
    TransitionKeyFromCooldown::dispatch($key)->delay($retryAfter);
}
```

#### `recordTokenUsage(GeminiApiKey $key, int $inputTokens, int $outputTokens)`
Tracks cumulative token usage per key.

```php
public function recordTokenUsage(GeminiApiKey $key, int $inputTokens, int $outputTokens)
{
    $totalTokens = $inputTokens + $outputTokens;
    
    $key->increment('total_tokens', $totalTokens);

    GeminiOperationLog::create([
        'event_type' => 'TOKENS_RECORDED',
        'api_key_slot' => $key->slot,
        'message' => "Used {$totalTokens} tokens (input: {$inputTokens}, output: {$outputTokens})",
        'metadata' => [
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens_slot' => $key->total_tokens + $totalTokens,
        ],
    ]);
}
```

---

## 5. Emergency Mode

### 5.1 Trigger Conditions
Emergency Mode is triggered when:
- All 10 API key slots have `status = 'expired'`
- No 'active' or recoverable 'cooldown' keys remain
- System cannot serve AI requests

### 5.2 Emergency Procedures

```php
public function triggerEmergencyMode()
{
    // 1. Pause all running agent tasks
    AgentTask::where('status', 'processing')
        ->update(['is_paused' => true]);

    // 2. Log event
    GeminiOperationLog::create([
        'event_type' => 'EMERGENCY_MODE_ACTIVATED',
        'message' => 'All API keys exhausted. System in manual mode.',
    ]);

    // 3. Notify admin via alert
    Notification::sendAdminAlert(
        subject: 'CRITICAL: All Gemini API Keys Exhausted',
        message: 'All 10 API key slots are expired. Please rotate keys or check quota.'
    );

    // 4. Queue pending requests for retry
    // They'll be auto-retried once a key becomes active
    $this->scheduleRetryBatch();

    // 5. Set system to manual-approval mode
    Config::set('nexussoul.override_mode', 'manual');
}
```

### 5.3 Recovery from Emergency
When a new API key is rotated/added:

```php
public function recoverFromEmergency(string $newApiKey)
{
    // 1. Create or update a key slot
    $key = GeminiApiKey::updateOrCreate(
        ['slot' => 1], // Find empty/oldest slot
        [
            'api_key' => encrypt($newApiKey),
            'status' => 'active',
            'total_tokens' => 0,
        ]
    );

    // 2. Resume paused tasks
    AgentTask::where('is_paused', true)
        ->update(['is_paused' => false]);

    // 3. Log recovery
    GeminiOperationLog::create([
        'event_type' => 'EMERGENCY_RECOVERED',
        'message' => 'New API key added, system recovered',
        'metadata' => ['new_key_slot' => $key->slot],
    ]);

    // 4. Process queued requests
    $this->processPendingRequests();
}
```

---

## 6. Monitoring & Telemetry

### 6.1 Telemetry Metrics
Track usage by module to identify bottlenecks:

```php
$metrics = GeminiOperationLog::selectRaw('
    module, 
    SUM(metadata->>"$.tokens_used") as total_tokens,
    COUNT(*) as call_count
')
->where('created_at', '>=', now()->subDay())
->groupBy('module')
->get();

// Output:
// module: "chat", total_tokens: 45000, call_count: 120
// module: "task", total_tokens: 30000, call_count: 45
// module: "vector_sync", total_tokens: 25000, call_count: 10
```

### 6.2 Key Health Dashboard
Monitor key status in real-time:

```php
$keyStatus = GeminiApiKey::selectRaw('
    status,
    COUNT(*) as count,
    AVG(total_tokens) as avg_tokens,
    MAX(last_error) as recent_error
')
->groupBy('status')
->get();

// Displays: Active: 5, Cooldown: 2, Expired: 3
```

---

## 7. Configuration (.env)

```env
# Gemini API Configuration
GEMINI_API_DEFAULT_MODEL=gemini-2.0-flash
GEMINI_API_TIMEOUT=30
GEMINI_API_RETRY_ATTEMPTS=3
GEMINI_API_FALLBACK_MODE=manual

# Key Rotation Settings
GEMINI_KEY_POOL_SIZE=10
GEMINI_COOLDOWN_BASE_SECONDS=20
GEMINI_EMERGENCY_ALERT_EMAIL=admin@nexussoul.com
```

---

## 8. Error Handling & Fallbacks

### 8.1 Error Detection
```php
if (strpos($error, 'Quota exceeded') !== false) {
    // Quota error -> mark as expired
} elseif (strpos($error, 'Rate limit exceeded') !== false) {
    // Rate limit -> temporary cooldown
} elseif (strpos($error, 'Invalid API key') !== false) {
    // Auth error -> mark as expired
} else {
    // Transient error -> retry with exponential backoff
}
```

### 8.2 Fallback Strategy
If all keys are exhausted:
1. **For User Chat**: Return "System temporarily in manual mode"
2. **For Agent Tasks**: Pause task with "Waiting for key recovery" status
3. **For Background Jobs**: Queue request with exponential backoff

---

## 9. Usage Examples

### 9.1 Making an API Call with Automatic Key Selection
```php
$keyManager = app(GeminiKeyManager::class);
$key = $keyManager->getNextAvailableKey();

if (!$key) {
    throw new NoAvailableKeysException('All API keys exhausted');
}

try {
    $response = app(GeminiService::class)->generate(
        apiKey: $key->api_key,
        prompt: "...",
        model: config('gemini.default_model')
    );

    // Record successful usage
    $keyManager->recordTokenUsage(
        $key,
        $response['usageMetadata']['inputTokens'],
        $response['usageMetadata']['outputTokens']
    );

} catch (QuotaExceededException $e) {
    $keyManager->handleQuotaExceeded($key, $e->getErrorPayload());
    // Automatically retry with next key
    return $this->generateWithNextKey($prompt);
    
} catch (RateLimitException $e) {
    $keyManager->handleRateLimit($key, $e->getErrorPayload());
    // Temporarily disable this key, use next one
}
```

### 9.2 Monitoring Key Health
```php
// CLI Command
php artisan gemini:status

// Output:
Active Keys: 5
Cooldown Keys: 2 (next retry in 45s, 20s)
Expired Keys: 3
Emergency Mode: OFF

Total Tokens Used Today: 125,450
Tokens by Module:
  - Chat: 45,000
  - Tasks: 30,000
  - Vector Sync: 25,000
```

---

## 10. Testing & Debugging

### 10.1 Simulating Quota Exceeded
```bash
# In Tinker
>>> $key = GeminiApiKey::first();
>>> $key->status = 'expired';
>>> $key->save();

# Verify key rotates
>>> app(GeminiKeyManager::class)->getNextAvailableKey();
// Returns next active key
```

### 10.2 Checking Error Logs
```bash
# Latest quota errors
GeminiOperationLog::where('event_type', 'QUOTA_EXCEEDED')
    ->latest()
    ->limit(10)
    ->get();
```

---

## 11. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| "All keys exhausted" error | All 10 slots are expired | Add new API key via dashboard or CLI |
| Requests stuck in queue | Emergency mode, no active keys | Rotate API key to recover |
| Key constantly cycling cooldown | Rate limit being hit frequently | Reduce request frequency or add delays |
| Token usage unusually high | Inefficient prompts or vector sync loop | Audit prompts and sync frequency |

---

## 12. Best Practices

1. **Regular Monitoring**: Check key health daily via Horizon dashboard
2. **Token Budgeting**: Set alerts when a key reaches 80% of daily quota
3. **Load Balancing**: Distribute requests evenly across active keys
4. **Graceful Degradation**: Always provide a manual-mode fallback
5. **Key Rotation Schedule**: Plan key additions before quota exhaustion
6. **Detailed Logging**: Every quota/rate-limit event should be logged for analysis
