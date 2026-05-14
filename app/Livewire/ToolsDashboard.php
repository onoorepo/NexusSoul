<?php

namespace App\Livewire;

use App\Models\MissionRegistry;
use App\Models\AgentTaskStep;
use App\Ai\Tools\NexusToolbox;
use Livewire\Component;

class ToolsDashboard extends Component
{
    public function render()
    {
        // Fetch last 50 tool executions from across the system
        $executions = AgentTaskStep::where('type', 'TOOL_CALL')
            ->with('task')
            ->latest()
            ->take(30)
            ->get();

        $toolSpecs = NexusToolbox::getSpecs();

        return view('livewire.tools-dashboard', [
            'executions' => $executions,
            'toolSpecs'  => $toolSpecs,
        ])->layout('layouts.app');
    }
}
