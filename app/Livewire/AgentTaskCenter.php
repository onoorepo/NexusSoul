<?php

namespace App\Livewire;

use App\Livewire\Traits\TracksActionProgress;
use App\Models\AgentTask;
use App\Models\MissionRegistry;
use App\Jobs\ExecuteAgentTaskJob;
use App\Services\MissionRegistryService;
use Livewire\Component;

class AgentTaskCenter extends Component
{
    use TracksActionProgress;

    public $title = '';
    public $description = '';
    public $selectedTaskId = null;

    protected $rules = [
        'title' => 'required|min:5|max:255',
        'description' => 'required|min:10',
    ];

    public function createTask()
    {
        $this->validate();

        $actionId = $this->startAction('task', 'Creating agent mission...', 30.0);

        $task = AgentTask::create([
            'title' => $this->title,
            'description' => $this->description,
            'status' => 'pending',
            'execution_logs' => ['[SYSTEM] Mission initialized. Waiting for uplink...']
        ]);

        app(MissionRegistryService::class)->log($task->id, 'SYSTEM', 'Mission created via Web UI.');

        ExecuteAgentTaskJob::dispatch($task->id);

        $this->completeAction($actionId);
        $this->reset(['title', 'description']);
        session()->flash('message', 'MISSION_LAUNCHED: Agent has been dispatched.');
    }

    public function pauseTask($id)
    {
        $actionId = $this->startAction('task', 'Pausing mission...', 5.0);
        
        $task = AgentTask::findOrFail($id);
        $task->update(['is_paused' => true]);
        app(MissionRegistryService::class)->log($id, 'ADMIN', 'Mission paused via Web UI.');
        
        $this->completeAction($actionId);
    }

    public function resumeTask($id)
    {
        $actionId = $this->startAction('task', 'Resuming mission...', 30.0);
        
        $task = AgentTask::findOrFail($id);
        $task->update(['is_paused' => false, 'status' => 'pending']);
        app(MissionRegistryService::class)->log($id, 'ADMIN', 'Mission resumed via Web UI.');
        ExecuteAgentTaskJob::dispatch($id);
        
        $this->completeAction($actionId);
    }

    public function cancelTask($id)
    {
        $actionId = $this->startAction('task', 'Cancelling mission...', 3.0);
        
        $task = AgentTask::findOrFail($id);
        $task->update(['status' => 'failed', 'is_paused' => false]);
        app(MissionRegistryService::class)->log($id, 'ADMIN', 'Mission aborted via Web UI.');
        
        $this->completeAction($actionId);
    }

    public function deleteTask($id)
    {
        $actionId = $this->startAction('task', 'Deleting mission...', 2.0);
        AgentTask::findOrFail($id)->delete();
        $this->completeAction($actionId);
    }

    public function render()
    {
        return view('livewire.agent-task-center', [
            'tasks' => AgentTask::with(['steps'])->latest()->take(15)->get(),
        ]);
    }
}
