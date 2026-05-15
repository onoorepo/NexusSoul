<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeepWorkSession extends Model
{
    protected $fillable = [
        'user_id',
        'started_at',
        'ended_at',
        'duration_minutes',
        'remaining_minutes',
        'remaining_seconds',
    ];
}
