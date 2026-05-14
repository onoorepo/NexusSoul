<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CopilotSuggestion extends Model
{
    protected $fillable = [
        'conversation_id',
        'suggestions',
        'analysis'
    ];

    protected $casts = [
        'suggestions' => 'array',
        'analysis' => 'array',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
