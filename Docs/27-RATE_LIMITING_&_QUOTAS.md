# 🔐 Rate Limiting, Quotas & Request Management

## 1. Overview
NexusSoul implements **multi-layered rate limiting** to ensure system stability, prevent abuse, and maximize API quota usage. The system applies limits at three levels: Webhook (WAHA), Gemini API, and Redis Queue.

---

## 2. Webhook Rate Limiting (WAHA Incoming)

### 2.1 Global Rate Limiter
Prevents webhook flood attacks from WhatsApp/WAHA.

```php
// In config/rate-limiting.php
'webhook_global' => '1000 requests per minute',  // Total across all contacts
'webhook_per_contact' => '100 requests per 5 minutes',  // Per individual contact
'webhook_burst' => '5 requests per second',  // Instantaneous spike protection
```

### 2.2 Implementation
```php
// In WebhookController@whatsapp()
Route::post('/api/webhook/whatsapp', function (Request $request) {
    // Rate limit check
    if (RateLimiter::tooManyAttempts('webhook:global:' . $request->ip(), 1000)) {
        return response()->json(['error' => 'Rate limit exceeded'], 429);
    }

    RateLimiter::hit('webhook:global:' . $request->ip(), 60); // 60-second decay

    // Per-contact limiting
    $contactId = extractPhoneFromPayload($request);
    if (RateLimiter::tooManyAttempts("webhook:contact:$contactId", 100)) {
        return response()->json(['error' => 'Contact rate limit exceeded'], 429);
    }

    RateLimiter::hit("webhook:contact:$contactId", 300); // 5-minute decay

    // Proceed with message processing
    return MessageRouterAction::dispatch($request);
});
```

### 2.3 Monitoring
```bash
# Check rate limit status
php artisan rate-limit:status

# Output:
webhook:global:192.168.1.1       : 450 / 1000
webhook:contact:123              : 35 / 100
webhook:contact:456              : 89 / 100
```

---

## 3. Gemini API Quotas

### 3.1 Quota Types
Google's free tier has:
- **Request Quota**: Max 10,000 requests/day (per key)
- **Token Quota**: Max 1M input tokens/month (per key)
- **Rate Limit**: 5 requests/minute (per key)

### 3.2 Quota Monitoring per Key
```php
class GeminiQuotaMonitor
{
    public function checkQuotaHealth(GeminiApiKey $key): array
    {
        $today = now()->startOfDay();
        
        // Daily request count
        $requestsToday = GeminiOperationLog::where('api_key_slot', $key->slot)
            ->where('created_at', '>=', $today)
            ->count();

        // Month token usage
        $thisMonth = now()->startOfMonth();
        $tokensThisMonth = GeminiOperationLog::where('api_key_slot', $key->slot)
            ->where('created_at', '>=', $thisMonth)
            ->sum(DB::raw("metadata->>'tokens_used'"));

        return [
            'requests_today' => $requestsToday,
            'requests_remaining' => max(0, 10000 - $requestsToday),
            'request_quota_percent' => ($requestsToday / 10000) * 100,
            
            'tokens_this_month' => $tokensThisMonth,
            'tokens_remaining' => max(0, 1000000 - $tokensThisMonth),
            'token_quota_percent' => ($tokensThisMonth / 1000000) * 100,
            
            'status' => $this->determineStatus($requestsToday, $tokensThisMonth),
        ];
    }

    private function determineStatus(int $requests, int $tokens): string
    {
        if ($requests >= 10000 || $tokens >= 1000000) {
            return 'EXHAUSTED';  // Quota hit
        }
        
        if ($requests >= 9000 || $tokens >= 900000) {
            return 'CRITICAL';   // 90%+ used
        }
        
        if ($requests >= 7000 || $tokens >= 700000) {
            return 'WARNING';    // 70%+ used
        }
        
        return 'HEALTHY';
    }
}

// Usage
$monitor = app(GeminiQuotaMonitor::class);
$health = $monitor->checkQuotaHealth($key);

// Output:
[
    'requests_today' => 2500,
    'request_quota_percent' => 25,
    'status' => 'HEALTHY',
]
```

### 3.3 Proactive Quota Prevention

```php
class GeminiRequestGate
{
    public function canMakeRequest(GeminiApiKey $key): bool
    {
        $monitor = app(GeminiQuotaMonitor::class);
        $health = $monitor->checkQuotaHealth($key);

        // Block if status is EXHAUSTED or CRITICAL
        if (in_array($health['status'], ['EXHAUSTED', 'CRITICAL'])) {
            return false;
        }

        // Check rate limit (5 requests/minute per key)
        $lastMinute = GeminiOperationLog::where('api_key_slot', $key->slot)
            ->where('created_at', '>=', now()->subMinute())
            ->count();

        return $lastMinute < 5;
    }

    public function estimateTokenCost(string $prompt): int
    {
        // Rough estimation: 1 token ≈ 4 characters
        return ceil(strlen($prompt) / 4);
    }
}

// Before making a call
$gate = app(GeminiRequestGate::class);

if (!$gate->canMakeRequest($key)) {
    throw new QuotaExceededException('API key at capacity');
}

$estimatedCost = $gate->estimateTokenCost($prompt);
if ($estimatedCost > 50000) {
    // Very large request - warn admin
    Notification::sendAdminAlert("Large request: {$estimatedCost} tokens");
}
```

---

## 4. Redis Queue Rate Limiting

### 4.1 Job Queue Backpressure
Control how many background jobs process simultaneously.

```php
// In config/queue.php
'redis' => [
    'driver' => 'redis',
    'connection' => 'default',
    'queue' => env('QUEUE_NAME', 'default'),
    'retry_after' => 90,
    'block_for' => null,
],

// Horizon pool configuration (config/horizon.php)
'production' => [
    [
        'name' => 'default',
        'connection' => 'redis',
        'queue' => 'default',
        'balance' => 'auto',
        'maxProcesses' => 5,        // Max 5 concurrent jobs
        'maxTime' => 0,
        'memory' => 256,
        'timeout' => 60,
    ],
    [
        'name' => 'vector_sync',
        'connection' => 'redis',
        'queue' => 'vector_sync',
        'maxProcesses' => 2,        // Lower priority
    ],
    [
        'name' => 'mail',
        'connection' => 'redis',
        'queue' => 'mail',
        'maxProcesses' => 3,
    ],
],
```

### 4.2 Job Throttling
```php
class ProcessAgentTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public AgentTask $task,
    ) {
        // Throttle: Only 2 of these jobs run concurrently
        $this->onQueue('default');
        $this->afterCommit();
    }

    public function handle()
    {
        // Check if we should throttle
        if (!$this->shouldProceed()) {
            $this->release(30); // Retry in 30 seconds
            return;
        }

        // Execute task
        $this->task->execute();
    }

    private function shouldProceed(): bool
    {
        // Count currently-processing tasks
        $processingCount = AgentTask::where('status', 'processing')
            ->where('queue_name', 'default')  // Only this queue
            ->count();

        return $processingCount < 2;  // Max 2 concurrent
    }
}
```

---

## 5. Contact-Level Rate Limiting

### 5.1 Per-Contact Quota
Prevent a single contact from consuming all API quota.

```php
class ContactQuotaManager
{
    public function getContactDailyLimit(Contact $contact): int
    {
        // Base limit: 1000 tokens/day
        $baseLimit = 1000;

        // Multiply by engagement mode
        $multiplier = match ($contact->engagement_mode) {
            'auto' => 2.0,       // 2000 tokens
            'copilot' => 1.5,    // 1500 tokens
            'gatekeeper' => 0.5, // 500 tokens
            'manual' => 0.1,     // 100 tokens
        };

        // VIP multiplier
        if ($contact->tags()->where('tag_name', 'VIP')->exists()) {
            $multiplier *= 2.0;  // Double for VIP
        }

        return (int)($baseLimit * $multiplier);
    }

    public function getContactDailyUsage(Contact $contact): int
    {
        return GeminiOperationLog::whereHas('message', function ($q) {
            $q->where('conversation_id', $contact->conversations()->pluck('id'));
        })
        ->where('created_at', '>=', now()->startOfDay())
        ->sum(DB::raw("metadata->>'tokens_used'"));
    }

    public function canInteractWithContact(Contact $contact): bool
    {
        $limit = $this->getContactDailyLimit($contact);
        $usage = $this->getContactDailyUsage($contact);

        return $usage < $limit;
    }
}

// In MessageRouterAction
$quotaManager = app(ContactQuotaManager::class);

if (!$quotaManager->canInteractWithContact($contact)) {
    // Silently switch to manual mode
    return ManualApprovalAction::queue($message);
}
```

### 5.2 Fairness: Token Distribution
```php
class TokenDistributionScheduler
{
    // Run daily at midnight
    protected function schedule(Schedule $schedule)
    {
        $schedule->call(function () {
            $totalBudget = 1000000; // 1M tokens/month
            $activeContacts = Contact::where('engagement_mode', '!=', 'manual')->count();
            
            $tokensPerContact = (int)($totalBudget / $activeContacts);

            // Reset daily quotas
            foreach (Contact::all() as $contact) {
                $contact->update([
                    'daily_tokens_allocated' => min(
                        $tokensPerContact,
                        $this->getContactWeight($contact) * $tokensPerContact
                    ),
                ]);
            }
        })->dailyAt('00:00');
    }

    private function getContactWeight(Contact $contact): float
    {
        $weight = 1.0;

        // Adjustment by engagement mode
        $weight *= match ($contact->engagement_mode) {
            'auto' => 2.0,
            'copilot' => 1.5,
            default => 1.0,
        };

        // VIP boost
        if ($contact->tags()->where('tag_name', 'VIP')->exists()) {
            $weight *= 2.0;
        }

        return $weight;
    }
}
```

---

## 6. Request Prioritization

### 6.1 Priority Queue
```php
// in config/queue.php - Job prioritization

class UserChatMessage implements ShouldQueue
{
    public $queue = 'high';   // User-initiated messages get high priority
}

class BackgroundAnalysis implements ShouldQueue
{
    public $queue = 'low';    // Batch jobs get low priority
}

class VIPContactMessage implements ShouldQueue
{
    public function __construct(Message $message)
    {
        $this->message = $message;
        
        // Dynamic priority
        if ($message->contact->tags()->where('tag_name', 'VIP')->exists()) {
            $this->queue = 'high';
        } else {
            $this->queue = 'default';
        }
    }
}

// Horizon configuration
'default' => [
    [
        'name' => 'high',
        'connection' => 'redis',
        'queue' => 'high',
        'maxProcesses' => 10,   // More workers for high priority
    ],
    [
        'name' => 'default',
        'connection' => 'redis',
        'queue' => 'default',
        'maxProcesses' => 5,
    ],
    [
        'name' => 'low',
        'connection' => 'redis',
        'queue' => 'low',
        'maxProcesses' => 2,    // Fewer workers for low priority
    ],
],
```

---

## 7. Fallback Strategies Under Quota Stress

### 7.1 Graceful Degradation
```php
class MessageRouterAction
{
    public function handle(Message $message)
    {
        $contact = $message->conversation->contact;

        // Check quota status
        if (!app(GeminiRequestGate::class)->canMakeRequest($activeKey)) {
            // Fallback 1: Use cached response
            if ($cachedResponse = $this->getCachedResponse($message)) {
                return $cachedResponse;
            }

            // Fallback 2: Use template-based response
            if ($response = $this->getTemplateResponse($contact)) {
                return $response;
            }

            // Fallback 3: Defer to manual
            return ApprovalRequest::create([
                'message_id' => $message->id,
                'reason' => 'API quota temporarily exceeded',
            ]);
        }

        // Normal AI response
        return NexusAgent::respond($message);
    }
}
```

### 7.2 Emergency Throttling
```php
class EmergencyThrottleManager
{
    public function activateThrottle()
    {
        // When critical quota threshold reached (90%+)
        Config::set([
            'nexussoul.request_timeout' => 15,        // Shorter timeout
            'nexussoul.max_tokens_per_request' => 500, // Smaller responses
            'nexussoul.enable_caching' => true,        // Use more cache
        ]);

        // Pause background jobs
        AgentTask::where('status', 'processing')
            ->update(['is_paused' => true]);

        // Alert admin
        Notification::sendAdminAlert('Emergency throttle activated due to quota stress');
    }

    public function releaseThrottle()
    {
        // When quota recovers
        Config::reset([
            'nexussoul.request_timeout',
            'nexussoul.max_tokens_per_request',
            'nexussoul.enable_caching',
        ]);

        // Resume paused tasks
        AgentTask::where('is_paused', true)
            ->update(['is_paused' => false]);
    }
}
```

---

## 8. Configuration (.env)

```env
# WAHA Webhook Rate Limiting
WAHA_RATE_LIMIT_GLOBAL=1000
WAHA_RATE_LIMIT_PER_CONTACT=100
WAHA_RATE_LIMIT_WINDOW_SECONDS=60

# Gemini API Quotas
GEMINI_DAILY_REQUEST_QUOTA=10000
GEMINI_MONTHLY_TOKEN_QUOTA=1000000
GEMINI_REQUESTS_PER_MINUTE=5
GEMINI_QUOTA_ALERT_THRESHOLD_PERCENT=80

# Queue Limits
QUEUE_MAX_CONCURRENT_JOBS=5
QUEUE_AGENT_TASK_MAX=2
QUEUE_VECTOR_SYNC_MAX=1

# Contact Quota
CONTACT_DAILY_TOKENS_BASE=1000
CONTACT_QUOTA_AUTO_MODE_MULTIPLIER=2.0
CONTACT_QUOTA_VIP_MULTIPLIER=2.0

# Emergency Mode
EMERGENCY_THROTTLE_THRESHOLD_PERCENT=90
EMERGENCY_THROTTLE_ENABLE=true
```

---

## 9. Monitoring & Alerting

### 9.1 Real-time Dashboard
```bash
# CLI command
php artisan nexussoul:quota-status

Output:
═══════════════════════════════════════════════════════════
                    QUOTA STATUS REPORT
═══════════════════════════════════════════════════════════

🔑 API KEYS:
  Slot 1 (Active)     : 2,450 reqs today | 450k tokens/month | ✅ Healthy
  Slot 2 (Active)     : 1,890 reqs today | 380k tokens/month | ✅ Healthy
  Slot 3 (Cooldown)   : Rate limit, recovery in 15s
  Slot 4-10 (Expired) : Quota exceeded

📊 QUEUE STATUS:
  High Priority:    3 jobs (max 10)
  Default:          7 jobs (max 5) ⚠️  OVERLOAD
  Low Priority:     1 job  (max 2)

👥 CONTACT QUOTAS (Top 5):
  Contact 123 (VIP)        : 8,500 / 10,000 tokens used (85%) ⚠️
  Contact 456 (Standard)   : 3,200 / 2,000 tokens used (160%) ❌ EXCEEDED
  Contact 789 (Standard)   : 1,500 / 2,000 tokens used (75%)
  ...

🚨 ALERTS:
  ⚠️  Default queue overloaded (7/5)
  ❌ Contact 456 exceeded daily quota
  ⚠️  API slot 1 at 85% monthly quota
```

### 9.2 Alert Rules
```php
class QuotaAlertRules
{
    public function check()
    {
        // Alert 1: API key at 80%+ quota
        foreach (GeminiApiKey::all() as $key) {
            $monitor = app(GeminiQuotaMonitor::class);
            $health = $monitor->checkQuotaHealth($key);
            
            if ($health['request_quota_percent'] >= 80) {
                Alert::create('QUOTA_WARNING', "Key {$key->slot} at {$health['request_quota_percent']}%");
            }
        }

        // Alert 2: Queue backlog growing
        $defaultQueue = Queue::size('default');
        if ($defaultQueue > 50) {
            Alert::create('QUEUE_BACKLOG', "Default queue has {$defaultQueue} jobs");
        }

        // Alert 3: Contact exceeded personal quota
        $exceeding = Contact::where('daily_tokens_used', '>', DB::raw('daily_tokens_allocated'))->get();
        foreach ($exceeding as $contact) {
            Alert::create('CONTACT_QUOTA_EXCEEDED', "Contact {$contact->id} exceeded quota");
        }
    }
}
```

---

## 10. Best Practices

1. **Monitor Daily**: Check quota status every morning
2. **Plan Ahead**: Pre-rotate API keys before exhaustion
3. **Distribute Load**: Spread high-volume contacts across hours
4. **Use Caching**: Cache common AI responses (rules, memory retrieval)
5. **Batch Operations**: Combine multiple requests when possible
6. **Graceful Fallback**: Always have a manual-mode backup
7. **Test Limits**: Regularly test quota exhaustion scenarios
8. **Document Usage**: Track which features use the most tokens

---

## 11. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| "Rate limit exceeded" errors | Too many requests/minute | Space out requests or use lower-priority queue |
| Quota exhaustion too fast | Inefficient prompts | Audit and optimize system prompts |
| Queue backlog growing | Not enough workers | Increase Horizon process counts |
| Contact quota exceeded | High-engagement contact | Manually adjust contact quota multiplier |
| Emergency mode active | All keys exhausted | Rotate new API key immediately |
