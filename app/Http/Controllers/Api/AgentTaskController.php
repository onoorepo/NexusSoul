<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentTask;
use App\Models\MissionRegistry;
use App\Jobs\ExecuteAgentTaskJob;
use App\Services\MissionRegistryService;
use Illuminate\Http\Request;

class AgentTaskController extends Controller
{
    public function __construct(protected MissionRegistryService $registry) {}

    /**
     * Control task execution (pause, resume, cancel)
     */
    public function control(Request $request, int $id)
    {
        $request->validate([
            'action' => 'required|in:pause,resume,cancel,delete'
        ]);

        $task = AgentTask::findOrFail($id);
        $action = $request->action;

        switch ($action) {
            case 'pause':
                $task->update(['is_paused' => true]);
                $this->registry->log($id, 'ADMIN', 'Mission paused by admin.');
                break;

            case 'resume':
                $task->update(['is_paused' => false, 'status' => 'pending']);
                $this->registry->log($id, 'ADMIN', 'Mission resumed by admin.');
                ExecuteAgentTaskJob::dispatch($id);
                break;

            case 'cancel':
                $task->update(['status' => 'failed', 'is_paused' => false]);
                $this->registry->log($id, 'ADMIN', 'Mission cancelled and aborted.');
                break;

            case 'delete':
                $task->delete();
                return response()->json(['message' => 'Mission data purged.']);
        }

        return response()->json([
            'status' => 'success',
            'task_status' => $task->status,
            'is_paused' => $task->is_paused
        ]);
    }

    /**
     * Get registry logs for a task
     */
    public function registry(int $id)
    {
        $registries = MissionRegistry::where('task_id', $id)->latest()->get();
        return response()->json($registries);
    }

    /**
     * Get full task status and information
     */
    public function show(int $id)
    {
        $task = AgentTask::with(['steps'])->findOrFail($id);
        return response()->json($task);
    }
}
