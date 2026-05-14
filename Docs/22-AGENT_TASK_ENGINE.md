# 🤖 Agent Task Engine: Architecture & Execution

## 1. Overview
The **Agent Task Engine** is NexusSoul's autonomous task processing system. It enables complex, long-running missions to be executed independently, with full persistence, step-by-step resumption, and detailed mission logging.

---

## 2. Core Architecture

### 2.1 Entity Model

```
┌──────────────┐     ┌─────────────────┐     ┌──────────────┐
│ agent_tasks  │────>│ agent_task_steps│     │mission_      │
│              │     │                 │────>│registries    │
│ - title      │     │ - step_number   │     │              │
│ - status     │     │ - type          │     │ - event_type │
│ - current... │     │ - content       │     │ - message    │
│ - is_paused  │     │ - created_at    │     │ - metadata   │
│              │     │                 │     │              │
└──────────────┘     └─────────────────┘     └──────────────┘
```

### 2.2 Table Structures

#### `agent_tasks`
| Field | Type | Purpose |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique task identifier |
| `title` | String | Human-readable task name |
| `description` | Text | Detailed requirements |
| `status` | Enum | `pending`, `processing`, `paused`, `completed`, `failed` |
| `current_step` | Integer | Index of next step to execute |
| `is_paused` | Boolean | Whether task is manually paused |
| `retry_count` | Integer | Auto-retry attempts if all keys quota-exceeded |
| `execution_logs` | JSON | Full trace of execution (deprecated, use mission_registries) |
| `completed_at` | Timestamp | When the task finished |
| `created_at` | Timestamp | When the task was created |

#### `agent_task_steps`
| Field | Type | Purpose |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique step identifier |
| `task_id` | ForeignID | Links to parent task |
| `step_number` | Integer | Sequential step index (0-based) |
| `type` | Enum | `THINKING`, `TOOL_CALL`, `TOOL_RESULT`, `ERROR`, `COMPLETION` |
| `content` | LongText | Step result or reasoning |
| `created_at` | Timestamp | Execution timestamp |

#### `mission_registries`
| Field | Type | Purpose |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique log entry |
| `task_id` | ForeignID | Links to parent task |
| `event_type` | Enum | `INFO`, `ERROR`, `SYSTEM`, `ADMIN_COMMAND`, `TOOL_RESULT` |
| `message` | Text | Human-readable event description |
| `metadata` | JSON | Contextual data (tool name, error details, etc.) |
| `created_at` | Timestamp | Event timestamp |

---

## 3. Task Lifecycle

### 3.1 State Machine
```
┌────────┐
│Pending │
└────┬───┘
     │ (Start command / Auto-trigger)
     ▼
┌──────────┐
│Processing│◄────────────────┐
└────┬─────┘                 │
     │ (Step executes)       │
     │                       │
     ├─► All steps done?     │
     │    YES: COMPLETED     │
     │    NO: Continue       │
     │                       │
     ├─► Error/Pause?        │
     │    YES: PAUSED        │
     │    NO: Continue       │
     │                       │
     ├─► All keys quota?     │
     │    YES: Wait + Retry  │
     │    (Resume from       │
     │     current_step)     │
     │                       │
     └──► Terminal error?    │
          YES: FAILED        │
          Goto END           │
          
┌──────────────┐
│  COMPLETED   │
│ / PAUSED /   │
│   FAILED     │
└──────────────┘
```

### 3.2 Control Commands
- **START**: Transition from `pending` → `processing`, initialize `current_step = 0`
- **PAUSE**: Halt execution, set `is_paused = true`, preserve `current_step`
- **RESUME**: Continue from `current_step`, set `is_paused = false`
- **CANCEL**: Mark as `failed`, do not execute further steps
- **RESET**: Clear steps and logs, return to `pending` state

---

## 4. Execution Model

### 4.1 Step-by-Step Processing
```php
// Simplified pseudocode
while ($task->current_step < count($task->steps)) {
    if ($task->is_paused) {
        break; // Wait for RESUME command
    }

    $step = $task->steps[$task->current_step];
    
    try {
        $result = $this->executeStep($step);
        
        // Log success
        MissionRegistry::log($task, 'STEP_EXECUTED', [
            'step_number' => $task->current_step,
            'type' => $step->type,
            'duration_ms' => $duration,
        ]);
        
        // Move to next step
        $task->increment('current_step');
        
    } catch (NoAvailableKeysException $e) {
        // Pause and wait for key recovery
        $task->update(['is_paused' => true]);
        MissionRegistry::log($task, 'ERROR', [
            'message' => 'All API keys exhausted, paused',
            'error' => $e->getMessage(),
        ]);
        break;
        
    } catch (Exception $e) {
        $task->update(['status' => 'failed']);
        MissionRegistry::log($task, 'ERROR', [
            'step_number' => $task->current_step,
            'error' => $e->getMessage(),
        ]);
        break;
    }
}

// Mark complete if all steps done
if ($task->current_step >= count($task->steps)) {
    $task->update([
        'status' => 'completed',
        'completed_at' => now(),
    ]);
}
```

### 4.2 Step Types

#### THINKING
AI performs reasoning (internal monologue).
```php
$step = AgentTaskStep::create([
    'task_id' => $task->id,
    'step_number' => 1,
    'type' => 'THINKING',
    'content' => "Let me analyze the contact's communication patterns...",
]);
```

#### TOOL_CALL
Agent calls an external tool (Vector search, WhatsApp API, etc.).
```php
$step = AgentTaskStep::create([
    'task_id' => $task->id,
    'step_number' => 2,
    'type' => 'TOOL_CALL',
    'content' => json_encode([
        'tool' => 'search_contact_memories',
        'params' => ['contact_id' => 123],
    ]),
]);
```

#### TOOL_RESULT
Result returned from a tool execution.
```php
$step = AgentTaskStep::create([
    'task_id' => $task->id,
    'step_number' => 3,
    'type' => 'TOOL_RESULT',
    'content' => json_encode([
        'tool' => 'search_contact_memories',
        'result' => ['memories' => [...], 'count' => 5],
    ]),
]);
```

#### ERROR
An error occurred during execution.
```php
$step = AgentTaskStep::create([
    'task_id' => $task->id,
    'step_number' => 4,
    'type' => 'ERROR',
    'content' => "Failed to retrieve memories: Database timeout",
]);
```

#### COMPLETION
Task successfully finished.
```php
$step = AgentTaskStep::create([
    'task_id' => $task->id,
    'step_number' => 5,
    'type' => 'COMPLETION',
    'content' => json_encode([
        'summary' => 'Task completed successfully',
        'result' => [...],
    ]),
]);
```

---

## 5. Mission Registry: Detailed Logging

### 5.1 Event Types
Every system event is logged:

| Event Type | Use Case |
| :--- | :--- |
| `INFO` | Task started, step completed, milestone reached |
| `ERROR` | Exceptions, validation failures, quota issues |
| `SYSTEM` | Automatic transitions, timeouts, retries |
| `ADMIN_COMMAND` | Manual pause, resume, cancel operations |
| `TOOL_RESULT` | Results from external tool calls |

### 5.2 Usage Examples

```php
// Log step execution
MissionRegistry::create([
    'task_id' => $task->id,
    'event_type' => 'INFO',
    'message' => 'Step 3 (TOOL_CALL: search_memories) executed successfully',
    'metadata' => [
        'step_number' => 3,
        'duration_ms' => 245,
        'result_size' => 5,
    ],
]);

// Log quota exhaustion
MissionRegistry::create([
    'task_id' => $task->id,
    'event_type' => 'ERROR',
    'message' => 'All API keys exhausted, task paused',
    'metadata' => [
        'current_step' => 2,
        'error_type' => 'QuotaExceeded',
        'will_retry_at' => now()->addSeconds(30),
    ],
]);

// Log admin command
MissionRegistry::create([
    'task_id' => $task->id,
    'event_type' => 'ADMIN_COMMAND',
    'message' => 'Task resumed by admin user (ID: 5)',
    'metadata' => [
        'admin_user_id' => 5,
        'resumed_from_step' => 2,
    ],
]);
```

### 5.3 Querying the Log
```php
// Get all events for a task
$events = MissionRegistry::where('task_id', $task->id)
    ->orderBy('created_at', 'asc')
    ->get();

// Get only errors
$errors = MissionRegistry::where('task_id', $task->id)
    ->where('event_type', 'ERROR')
    ->get();

// Timeline view
$timeline = MissionRegistry::where('task_id', $task->id)
    ->selectRaw('event_type, COUNT(*) as count, MIN(created_at) as first_at, MAX(created_at) as last_at')
    ->groupBy('event_type')
    ->get();
```

---

## 6. Task Controller: Commands & API

### 6.1 Create a New Task
```php
// Via Model
$task = AgentTask::create([
    'title' => 'Analyze customer engagement patterns',
    'description' => 'Analyze last 100 conversations for patterns',
    'status' => 'pending',
]);

// Via API
POST /api/tasks
{
    "title": "Weekly batch analysis",
    "description": "Analyze all contacts..."
}
```

### 6.2 Start/Pause/Resume/Cancel
```php
// Start a task
POST /api/tasks/{id}/start

// Pause execution
POST /api/tasks/{id}/pause
// Response: { "status": "paused", "current_step": 3 }

// Resume from paused state
POST /api/tasks/{id}/resume
// Response: { "status": "processing" }

// Cancel the task
POST /api/tasks/{id}/cancel
// Response: { "status": "failed", "message": "Cancelled by user" }

// Reset (clear steps and logs)
POST /api/tasks/{id}/reset
// Response: { "status": "pending", "current_step": 0 }
```

### 6.3 Fetch Task Details
```php
// Full task with steps and logs
GET /api/tasks/{id}
Response: {
    "id": 1,
    "title": "...",
    "status": "processing",
    "current_step": 2,
    "steps": [
        { "step_number": 0, "type": "THINKING", "content": "..." },
        { "step_number": 1, "type": "TOOL_CALL", "content": "..." },
        ...
    ],
    "mission_registries": [
        { "event_type": "INFO", "message": "...", "created_at": "..." },
        ...
    ]
}

// Mission registry timeline
GET /api/tasks/{id}/logs
Response: {
    "events": [...],
    "summary": {
        "total_events": 15,
        "errors": 1,
        "duration_minutes": 5
    }
}
```

---

## 7. Automatic Retry on Quota Exhaustion

### 7.1 Retry Logic
When all API keys are exhausted during a task:

```php
// In executeStep()
try {
    $response = app(GeminiService::class)->generate(...);
} catch (NoAvailableKeysException $e) {
    // Schedule retry
    $task->update([
        'is_paused' => true,
        'retry_count' => $task->retry_count + 1,
    ]);

    MissionRegistry::create([
        'task_id' => $task->id,
        'event_type' => 'SYSTEM',
        'message' => "All keys exhausted. Scheduled retry in 30s (attempt {$task->retry_count})",
        'metadata' => ['current_step' => $task->current_step],
    ]);

    // Schedule automatic resume
    ResumeTaskAfterQuotaRecovery::dispatch($task)
        ->delay(30);
}
```

### 7.2 Quota Recovery Watcher
```php
// In a scheduled job (every minute)
protected function schedule(Schedule $schedule)
{
    $schedule->call(function () {
        // Find paused tasks waiting for key recovery
        $tasksWaiting = AgentTask::where('is_paused', true)
            ->where('status', 'processing')
            ->where('retry_count', '>', 0)
            ->get();

        foreach ($tasksWaiting as $task) {
            // Check if any key is now active
            $activeKey = GeminiApiKey::where('status', 'active')->exists();
            
            if ($activeKey) {
                // Automatically resume
                $task->update(['is_paused' => false]);
                
                MissionRegistry::create([
                    'task_id' => $task->id,
                    'event_type' => 'SYSTEM',
                    'message' => 'Keys recovered, task auto-resumed',
                ]);
            }
        }
    })->everyMinute();
}
```

---

## 8. Configuration (.env)

```env
# Task Engine Settings
TASK_ENGINE_MAX_STEP_TIMEOUT=300          # 5 minutes per step
TASK_ENGINE_AUTO_CLEANUP_DAYS=30          # Delete old completed tasks
TASK_ENGINE_RETRY_MAX_ATTEMPTS=5          # Max auto-retries
TASK_ENGINE_RETRY_BACKOFF_SECONDS=30      # Initial backoff duration
TASK_ENGINE_ENABLE_TELEMETRY=true         # Track execution metrics
```

---

## 9. Usage Examples

### 9.1 Creating a Custom Task
```php
// Define custom task logic
class AnalyzeEngagementPatterns
{
    public function execute(AgentTask $task)
    {
        // Step 1: Think
        AgentTaskStep::create([
            'task_id' => $task->id,
            'step_number' => 0,
            'type' => 'THINKING',
            'content' => 'Analyzing last 100 conversations...',
        ]);

        // Step 2: Fetch conversations
        $conversations = Conversation::latest()
            ->limit(100)
            ->get();

        AgentTaskStep::create([
            'task_id' => $task->id,
            'step_number' => 1,
            'type' => 'TOOL_RESULT',
            'content' => json_encode(['count' => $conversations->count()]),
        ]);

        // Step 3: Summarize via AI
        $summary = app(GeminiService::class)->analyze($conversations);

        AgentTaskStep::create([
            'task_id' => $task->id,
            'step_number' => 2,
            'type' => 'TOOL_RESULT',
            'content' => $summary,
        ]);

        // Mark complete
        $task->update(['status' => 'completed', 'completed_at' => now()]);
    }
}
```

### 9.2 Querying Task History
```php
// Recent completed tasks
$completed = AgentTask::where('status', 'completed')
    ->latest('completed_at')
    ->limit(10)
    ->get();

// Tasks in progress
$processing = AgentTask::where('status', 'processing')
    ->orWhere('is_paused', true)
    ->get();

// Failed tasks for analysis
$failed = AgentTask::where('status', 'failed')
    ->latest()
    ->with('missionRegistries')
    ->get();
```

---

## 10. Monitoring & Debugging

### 10.1 Task Health Metrics
```bash
# In Tinker
>>> AgentTask::groupBy('status')->selectRaw('status, COUNT(*) as count')->get();

status         count
pending        2
processing     1
paused         3
completed      45
failed         1
```

### 10.2 Viewing a Task's Mission Log
```bash
# In Tinker
>>> $task = AgentTask::find(1);
>>> $task->missionRegistries()->latest()->limit(10)->get();

# Output shows chronological events leading to current state
```

### 10.3 Simulating Quota Error
```bash
# Set all keys to expired
>>> GeminiApiKey::update(['status' => 'expired']);

# Try to execute a step - will be paused automatically
>>> $task->start();

# Logs will show "All keys exhausted" error
>>> $task->missionRegistries()->latest()->first();
```

---

## 11. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| Task stuck in "processing" | Likely error in a step | Check mission_registries for ERROR events |
| Task paused repeatedly | All keys quota'd | Add new API key to recover |
| Step timeouts | Long-running operation | Increase `TASK_ENGINE_MAX_STEP_TIMEOUT` |
| Data inconsistency | Incomplete transaction | Use `task:reset` command |
| Memory usage high | Too many old task logs | Enable `TASK_ENGINE_AUTO_CLEANUP_DAYS` |

---

## 12. Best Practices

1. **Idempotent Steps**: Design steps so they can be safely re-executed
2. **Small Steps**: Keep individual steps focused and simple
3. **Detailed Logging**: Log state and results at each step
4. **Error Handling**: Provide meaningful error messages in mission_registries
5. **Timeout Guards**: Always set reasonable timeouts for external calls
6. **Test Resume Logic**: Verify tasks can resume from any step
7. **Monitor Quotas**: Watch for approaching quota exhaustion via telemetry
