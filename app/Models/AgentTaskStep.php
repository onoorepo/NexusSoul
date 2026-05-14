<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentTaskStep extends Model
{
    protected $fillable = ['task_id', 'step_number', 'type', 'content'];

    protected $casts = [
        'content' => 'array',
    ];

    public function task()
    {
        return $this->belongsTo(AgentTask::class, 'task_id');
    }
}
