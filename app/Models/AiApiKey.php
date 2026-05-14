<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiApiKey extends BaseModel
{
    protected $fillable = [
        'provider_id',
        'api_key',
        'slot',
        'is_active',
        'cooldown_until',
        'last_used_at',
        'usage_count',
    ];
    protected $casts = [
        'is_active' => 'boolean',
        'cooldown_until' => 'datetime',
        'last_used_at' => 'datetime',
        'usage_count' => 'integer',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    /**
     * Scope for keys that are not in cooldown and active.
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->where(function($q) {
                $q->whereNull('cooldown_until')
                  ->orWhere('cooldown_until', '<', now());
            });
    }

    public function flagAsExpired(string $reason): void
    {
        $this->update([
            'is_active' => false,
            'cooldown_until' => now()->addHour(),
        ]);
    }

    public function recordUsage(int $tokensIn, int $tokensOut): void
    {
        $this->increment('usage_count');
        $this->update(['last_used_at' => now()]);
    }
}
