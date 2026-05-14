<?php

namespace App\Models;

class AiAuditLog extends BaseModel
{
    protected $fillable = [
        'session_id',
        'provider',
        'model',
        'api_key_id',
        'request_payload',
        'response_payload',
        'tokens_in',
        'tokens_out',
        'latency_ms',
        'cost_micro_cents',
        'cache_hit',
        'error',
        'error_type',
    ];
    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'cost_micro_cents' => 'float',
        'cache_hit' => 'boolean',
    ];

    public function apiKey()
    {
        return $this->belongsTo(AiApiKey::class);
    }
}
