<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    protected $fillable = [
        'provider_id',
        'model_id',
        'display_name',
        'max_context_window',
        'modality',
        'pricing',
        'is_active',
    ];
    protected $casts = [
        'max_context_window' => 'integer',
        'pricing' => 'array',
        'is_active' => 'boolean',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class);
    }
}
