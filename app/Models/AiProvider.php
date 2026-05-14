<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class AiProvider extends BaseModel
{
    protected $fillable = ['name', 'slug', 'config', 'is_active', 'sync_endpoint'];
    protected $casts = [
        'config' => 'array',
        'is_active' => 'boolean',
    ];

    public function models(): HasMany
    {
        return $this->hasMany(AiModel::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(AiApiKey::class, 'provider_id');
    }
}
