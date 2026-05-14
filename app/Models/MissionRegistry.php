<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MissionRegistry extends Model
{
    protected $fillable = ['task_id', 'event_type', 'message', 'metadata'];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function task()
    {
        return $this->belongsTo(AgentTask::class, 'task_id');
    }
}
