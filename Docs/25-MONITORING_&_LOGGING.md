# 📊 Monitoring, Logging & Observability

## 1. Overview
**Comprehensive monitoring and logging** provides visibility into system health, enables debugging, and tracks performance metrics across all NexusSoul components.

---

## 2. Logging Architecture

### 2.1 Log Channels
```php
// config/logging.php

'channels' => [
    'stack' => [
        'driver' => 'stack',
        'channels' => ['single', 'slack'],
    ],

    'single' => [
        'driver' => 'single',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'days' => 7,
    ],

    'gemini' => [
        'driver' => 'single',
        'path' => storage_path('logs/gemini.log'),
        'level' => 'debug',
        'days' => 90,
    ],

    'webhook' => [
        'driver' => 'single',
        'path' => storage_path('logs/webhook.log'),
        'level' => 'info',
        'days' => 30,
    ],

    'vector' => [
        'driver' => 'single',
        'path' => storage_path('logs/vector.log'),
        'level' => 'debug',
        'days' => 30,
    ],

    'task_engine' => [
        'driver' => 'single',
        'path' => storage_path('logs/task_engine.log'),
        'level' => 'debug',
        'days' => 90,
    ],

    'slack' => [
        'driver' => 'slack',
        'url' => env('LOG_SLACK_WEBHOOK_URL'),
        'username' => 'NexusSoul Logger',
        'emoji' => ':robot_face:',
        'level' => 'critical',
    ],
]
```

### 2.2 Structured Logging
```php
// All logs include context and metadata

Log::channel('gemini')->info('API Call', [
    'api_key_slot' => 1,
    'model' => 'gemini-2.0-flash',
    'tokens_input' => 150,
    'tokens_output' => 75,
    'duration_ms' => 1250,
    'status' => 'success',
    'temperature' => 0.7,
]);

// Output format (JSON):
// {
//   "timestamp": "2026-05-12T10:30:45Z",
//   "level": "info",
//   "channel": "gemini",
//   "message": "API Call",
//   "context": {
//     "api_key_slot": 1,
//     "tokens_input": 150,
//     "tokens_output": 75,
//     "duration_ms": 1250,
//     "status": "success"
//   }
// }
```

---

## 3. Mission Registry: Application Event Log

The **Mission Registry** is NexusSoul's high-level event log for tasks, contacts, and system operations.

### 3.1 Event Types
```php
enum MissionRegistryEventType: string
{
    case INFO = 'INFO';              // General information
    case WARNING = 'WARNING';        // Non-critical issue
    case ERROR = 'ERROR';            // Error condition
    case SUCCESS = 'SUCCESS';        // Successful operation
    case SYSTEM = 'SYSTEM';          // System-level event
    case ADMIN_COMMAND = 'ADMIN_COMMAND';    // Admin action
    case TOOL_CALL = 'TOOL_CALL';    // AI tool invocation
    case TOOL_RESULT = 'TOOL_RESULT';        // Tool result
    case QUOTA_WARNING = 'QUOTA_WARNING';    // Quota alert
    case QUOTA_EXCEEDED = 'QUOTA_EXCEEDED';  // Quota hit
}
```

### 3.2 Mission Registry Queries
```php
// Get all events for a task
$events = MissionRegistry::where('task_id', $taskId)
    ->orderBy('created_at')
    ->get();

// Get errors in last 24 hours
$errors = MissionRegistry::where('event_type', 'ERROR')
    ->where('created_at', '>=', now()->subDay())
    ->get();

// Timeline of a specific contact
$contactTimeline = MissionRegistry::where('entity_type', 'contact')
    ->where('entity_id', $contactId)
    ->orderBy('created_at')
    ->get();

// System alerts
$alerts = MissionRegistry::whereIn('event_type', ['ERROR', 'QUOTA_EXCEEDED'])
    ->where('created_at', '>=', now()->subHours(6))
    ->get();
```

---

## 4. Metrics & Telemetry

### 4.1 Key Metrics to Track

| Metric | Collection | Usage |
| :--- | :--- | :--- |
| **API Calls/min** | GeminiOperationLog | Quota tracking |
| **Token Usage/hour** | GeminiOperationLog | Cost estimation |
| **Message Latency (p50, p95)** | Message timestamps | Performance |
| **Task Completion Rate** | AgentTask.status | Reliability |
| **Queue Depth** | Redis | Backpressure detection |
| **Vector Search Time** | VectorRetrievalLog | Performance |
| **Error Rate** | MissionRegistry | Health |
| **Uptime %** | Heartbeat checks | Availability |

### 4.2 Prometheus Metrics Export
```php
// app/Http/Controllers/MetricsController.php

class MetricsController extends Controller
{
    public function prometheus()
    {
        $metrics = [];

        // API call rate
        $apiCalls = GeminiOperationLog::where('created_at', '>=', now()->subHour())->count();
        $metrics[] = "# TYPE api_calls_per_hour gauge\n";
        $metrics[] = "api_calls_per_hour {$apiCalls}";

        // Token usage
        $tokensUsed = GeminiOperationLog::sum('metadata->tokens_used');
        $metrics[] = "# TYPE tokens_used_total counter\n";
        $metrics[] = "tokens_used_total {$tokensUsed}";

        // Queue depth
        $queueDepth = Queue::size('default');
        $metrics[] = "# TYPE queue_depth gauge\n";
        $metrics[] = "queue_depth {$queueDepth}";

        // Error count
        $errorCount = MissionRegistry::where('event_type', 'ERROR')
            ->where('created_at', '>=', now()->subHour())
            ->count();
        $metrics[] = "# TYPE errors_per_hour gauge\n";
        $metrics[] = "errors_per_hour {$errorCount}";

        return response(implode("\n", $metrics))
            ->header('Content-Type', 'text/plain');
    }
}

// Route
Route::get('/metrics/prometheus', [MetricsController::class, 'prometheus']);
```

---

## 5. Monitoring Dashboards

### 5.1 Real-Time Dashboard (Livewire)
```php
// app/Livewire/SystemMonitor.php

class SystemMonitor extends Component
{
    public function getSystemHealth()
    {
        return [
            'overall_status' => $this->calculateOverallHealth(),
            'metrics' => [
                'api_calls_today' => GeminiOperationLog::whereDate('created_at', today())->count(),
                'tokens_used_today' => GeminiOperationLog::whereDate('created_at', today())->sum('metadata->tokens_used'),
                'messages_processed' => Message::whereDate('created_at', today())->count(),
                'tasks_completed' => AgentTask::where('status', 'completed')->whereDate('completed_at', today())->count(),
                'errors_last_hour' => MissionRegistry::where('event_type', 'ERROR')->where('created_at', '>=', now()->subHour())->count(),
            ],
            'alerts' => $this->getActiveAlerts(),
            'queue_status' => [
                'default' => Queue::size('default'),
                'high' => Queue::size('high'),
                'vector_sync' => Queue::size('vector_sync'),
            ],
        ];
    }

    private function calculateOverallHealth(): string
    {
        $errorRate = $this->getErrorRateLast24Hours();
        $apiSuccess = $this->getAPISuccessRate();
        $queueHealth = $this->getQueueHealth();

        $score = ($apiSuccess * 40 + (100 - $errorRate) * 40 + $queueHealth * 20) / 100;

        return match {
            $score >= 95 => 'Excellent',
            $score >= 85 => 'Good',
            $score >= 70 => 'Warning',
            default => 'Critical',
        };
    }

    public function render()
    {
        return view('livewire.system-monitor', [
            'health' => $this->getSystemHealth(),
        ]);
    }
}
```

### 5.2 Grafana Integration
```bash
# Query: API Calls per Hour
SELECT
    DATE_TRUNC('hour', created_at) as time,
    COUNT(*) as api_calls,
    SUM(metadata->>'tokens_used')::int as tokens_used
FROM gemini_operation_logs
WHERE created_at >= now() - interval '24 hours'
GROUP BY 1
ORDER BY 1;

# Query: Error Rate Timeline
SELECT
    DATE_TRUNC('hour', created_at) as time,
    COUNT(*) as total_events,
    SUM(CASE WHEN event_type = 'ERROR' THEN 1 ELSE 0 END) as errors,
    ROUND(100.0 * SUM(CASE WHEN event_type = 'ERROR' THEN 1 ELSE 0 END) / COUNT(*), 2) as error_percentage
FROM mission_registries
WHERE created_at >= now() - interval '7 days'
GROUP BY 1;
```

---

## 6. Health Checks

### 6.1 System Health Endpoints
```php
// app/Http/Controllers/HealthController.php

class HealthController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'operational',
            'timestamp' => now(),
            'checks' => [
                'database' => $this->checkDatabase(),
                'gemini_api' => $this->checkGeminiAPI(),
                'pinecone' => $this->checkPinecone(),
                'redis' => $this->checkRedis(),
                'webhook' => $this->checkWebhookHealth(),
            ],
        ]);
    }

    private function checkDatabase(): array
    {
        try {
            DB::select('SELECT 1');
            return ['status' => 'healthy', 'latency_ms' => 5];
        } catch (Exception $e) {
            return ['status' => 'down', 'error' => $e->getMessage()];
        }
    }

    private function checkGeminiAPI(): array
    {
        $activeKeys = GeminiApiKey::where('status', 'active')->count();
        return [
            'status' => $activeKeys > 0 ? 'healthy' : 'degraded',
            'active_keys' => $activeKeys,
        ];
    }

    private function checkPinecone(): array
    {
        try {
            $response = app(PineconeService::class)->describeIndex();
            return [
                'status' => 'healthy',
                'vectors' => $response['total_vector_count'],
                'dimension' => $response['dimension'],
            ];
        } catch (Exception $e) {
            return ['status' => 'down', 'error' => $e->getMessage()];
        }
    }

    private function checkRedis(): array
    {
        try {
            Redis::ping();
            return ['status' => 'healthy'];
        } catch (Exception $e) {
            return ['status' => 'down', 'error' => $e->getMessage()];
        }
    }

    private function checkWebhookHealth(): array
    {
        $recentMessages = Message::where('created_at', '>=', now()->subHour())->count();
        return [
            'status' => $recentMessages > 0 ? 'healthy' : 'no_activity',
            'messages_last_hour' => $recentMessages,
        ];
    }
}

// Route
Route::get('/health', [HealthController::class, 'index']);
```

### 6.2 Scheduled Health Checks
```php
protected function schedule(Schedule $schedule)
{
    // Check system health every 5 minutes
    $schedule->call(function () {
        $health = app(HealthController::class)->index();

        foreach ($health['checks'] as $component => $status) {
            if ($status['status'] === 'down') {
                Alert::critical(
                    title: "Component Down: {$component}",
                    message: $status['error'] ?? 'Unknown error',
                );
            }
        }
    })->everyFiveMinutes();
}
```

---

## 7. Alerting Rules

### 7.1 Alert Conditions
```php
class AlertingRules
{
    public function evaluate(): void
    {
        // Rule 1: Error rate > 5%
        $errorRate = $this->calculateErrorRateLast24Hours();
        if ($errorRate > 5.0) {
            Alert::send('high_error_rate', "Error rate is {$errorRate}%");
        }

        // Rule 2: API key exhausted
        $exhaustedKeys = GeminiApiKey::where('status', 'expired')->count();
        if ($exhaustedKeys > 0) {
            Alert::send('api_key_exhausted', "{$exhaustedKeys} API keys expired");
        }

        // Rule 3: Queue backlog too large
        if (Queue::size('default') > 100) {
            Alert::send('queue_backlog', "Queue depth: " . Queue::size('default'));
        }

        // Rule 4: Database query slow
        if ($this->getSlowQueryCount() > 10) {
            Alert::send('slow_queries', "Slow queries detected");
        }

        // Rule 5: Webhook failures
        $failureRate = $this->getWebhookFailureRate();
        if ($failureRate > 2.0) {
            Alert::send('webhook_failures', "Webhook failure rate: {$failureRate}%");
        }

        // Rule 6: No recent backups
        $lastBackup = Backup::latest()->first();
        if (!$lastBackup || $lastBackup->created_at < now()->subHours(25)) {
            Alert::critical('backup_missing', 'No recent backup found');
        }
    }
}
```

### 7.2 Alert Channels
```php
// Email
Alert::send('high_error_rate', $message)
    ->via(['email:critical@nexussoul.com']);

// Slack
Alert::send('api_key_exhausted', $message)
    ->via(['slack:#alerts', 'slack:#ops-team']);

// PagerDuty (critical only)
Alert::critical('database_down', $message)
    ->via(['pagerduty:critical']);

// Uptime monitoring
Alert::send('webhook_failures', $message)
    ->trackingId('webhook-health')
    ->via(['uptime-robot']);
```

---

## 8. Log Analysis Tools

### 8.1 CLI Commands for Log Analysis
```bash
# View recent errors
php artisan log:errors --limit=20 --last-hours=24

# Search logs for pattern
php artisan log:search "quota exceeded" --channel=gemini

# Get performance statistics
php artisan log:performance --period=24-hours

# Export logs for analysis
php artisan log:export --channel=gemini --format=csv --output=/tmp/gemini.csv

# Tail logs in real-time
php artisan log:tail -f --channel=all
```

### 8.2 Log Aggregation (ELK Stack)
```yaml
# docker-compose.yml for ELK

version: '3'
services:
  elasticsearch:
    image: docker.elastic.co/elasticsearch/elasticsearch:8.0.0
    environment:
      - discovery.type=single-node
    ports:
      - "9200:9200"

  logstash:
    image: docker.elastic.co/logstash/logstash:8.0.0
    volumes:
      - ./logstash.conf:/usr/share/logstash/pipeline/logstash.conf
    ports:
      - "5000:5000"

  kibana:
    image: docker.elastic.co/kibana/kibana:8.0.0
    ports:
      - "5601:5601"
```

---

## 9. Configuration (.env)

```env
# Logging
LOG_CHANNEL=stack
LOG_LEVEL=debug
LOG_SLACK_WEBHOOK_URL=https://hooks.slack.com/...

# Monitoring
MONITORING_ENABLED=true
HEALTH_CHECK_INTERVAL=300  # seconds
ALERT_EMAIL=alerts@nexussoul.com
ALERT_SLACK_CHANNEL=#nexussoul-alerts

# Metrics
PROMETHEUS_ENABLED=true
METRICS_RETENTION_DAYS=90

# Log Retention
LOG_RETENTION_APPLICATION=7   # days
LOG_RETENTION_GEMINI=90       # days
LOG_RETENTION_WEBHOOK=30      # days
LOG_RETENTION_VECTOR=30       # days
```

---

## 10. Best Practices

1. **Structured Logging**: Always include context and metadata
2. **Log Retention**: Keep historical data for analysis
3. **Real-Time Monitoring**: Use Livewire dashboards for quick overview
4. **Alert Thresholds**: Set reasonable thresholds to avoid alert fatigue
5. **Regular Review**: Analyze logs weekly for patterns
6. **Performance Tracking**: Monitor latency and error rates continuously
7. **Documentation**: Document all alerts and their meanings
8. **Testing**: Regularly test alert delivery mechanisms

---

## 11. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| Too many alerts | Thresholds too low | Adjust alert thresholds |
| Missing logs | Log rotation aggressive | Increase retention |
| Dashboard slow | Too much data | Add time range filters |
| High disk usage | Logs not cleaned up | Enable auto-cleanup |
