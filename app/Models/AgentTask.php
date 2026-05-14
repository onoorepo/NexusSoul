<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentTask extends Model
{
    protected $fillable = [
        'title',
        'description',
        'status',
        'execution_logs',
        'completed_at'
    ];

    protected $casts = [
        'execution_logs' => 'array',
        'completed_at' => 'datetime',
        'is_paused' => 'boolean',
    ];

    public function steps()
    {
        return $this->hasMany(AgentTaskStep::class, 'task_id')->orderBy('step_number');
    }

    public function missionRegistries()
    {
        return $this->hasMany(MissionRegistry::class, 'task_id');
    }
}
