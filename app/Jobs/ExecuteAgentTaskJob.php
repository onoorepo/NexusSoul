<?php

namespace App\Jobs;

use App\Events\SystemLogEvent;
use App\Models\AgentTask;
use App\Models\AgentTaskStep;
use App\Ai\Agents\NexusAgent;
use App\Services\MissionRegistryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExecuteAgentTaskJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;

    public function __construct(protected int $taskId) {}

    public function handle(NexusAgent $agent, MissionRegistryService $registry): void
    {
        $task = AgentTask::find($this->taskId);
        if (!$task || $task->is_paused) return;

        $registry->log($this->taskId, 'SYSTEM', 'Mission thread resumed/started.');
        
        event(new SystemLogEvent(
            'Executing mission: ' . $task->title,
            10,
            'task',
            'task-' . $task->id,
            30.0
        ));

        $steps = AgentTaskStep::where('task_id', $this->taskId)->orderBy('step_number')->orderBy('id')->get();
        $history = [];
        
        if ($steps->isNotEmpty()) {
            $registry->log($this->taskId, 'SYSTEM', "Recovering state from " . $steps->count() . " previous steps.");
            
            $history[] = [
                'role' => 'user',
                'parts' => [['text' => "Task description: " . $task->description]]
            ];

            foreach ($steps as $step) {
                $history[] = [
                    'role' => ($step->type === 'TOOL_CALL' ? 'model' : 'user'),
                    'parts' => [$step->content]
                ];
            }
        }

        try {
            $totalSteps = 10;
            $currentProgress = 10;
            
            $onStep = function($number, $status, $result) use ($task, $registry, &$currentProgress, $totalSteps) {
                $currentLogs = $task->execution_logs;
                $currentLogs[] = "STEP #{$number} | STATUS: {$status} | RESULT: " . (is_string($result) ? $result : "Data processed.");
                $task->update(['execution_logs' => $currentLogs]);
                
                $progressIncrement = (int) (80 / max($number, 1));
                $newProgress = min(90, $currentProgress + $progressIncrement);
                $currentProgress = $newProgress;
                
                if ($status === 'CALLING_TOOL') {
                    $registry->log($task->id, 'INFO', "Agent requested tool execution: " . $result);
                    event(new SystemLogEvent(
                        'Calling tool: ' . ($result ?? 'unknown'),
                        $newProgress,
                        'task',
                        'task-' . $task->id
                    ));
                }
            };

            $finalResult = $agent->task($task->description, $this->taskId, $history, $onStep);

            if ($finalResult === 'MISSION_PAUSED') {
                $task->update(['status' => 'pending']);
                return;
            }

            $currentLogs = $task->execution_logs;
            $currentLogs[] = '[SYSTEM] Final Conclusion: ' . $finalResult;

            $task->update([
                'status' => 'completed',
                'execution_logs' => $currentLogs,
                'completed_at' => now()
            ]);

            $registry->log($this->taskId, 'SYSTEM', 'Mission successfully completed.');
            
            event(new SystemLogEvent(
                'Mission completed: ' . $task->title,
                100,
                'task',
                'task-' . $task->id
            ));

        } catch (\Exception $e) {
            $registry->log($this->taskId, 'ERROR', 'Fatal Job Exception: ' . $e->getMessage());
            $task->update(['status' => 'failed']);
            
            event(new SystemLogEvent(
                'Mission failed: ' . $e->getMessage(),
                0,
                'task',
                'task-' . $task->id
            ));
        }
    }
}
