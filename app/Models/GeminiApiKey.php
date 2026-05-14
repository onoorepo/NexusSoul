<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeminiApiKey extends BaseModel
{
    protected $fillable = [
        'api_key',
        'is_active',
        'is_cooling_down',
        'cooldown_until',
        'last_used_at',
        'usage_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_cooling_down' => 'boolean',
        'cooldown_until' => 'datetime',
        'last_used_at' => 'datetime',
        'usage_count' => 'integer',
    ];

    public static function safeAllKeys()
    {
        return static::query()->get();
    }
}