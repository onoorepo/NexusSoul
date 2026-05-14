<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_type',
        'body',
        'reasoning',
        'is_approved',
        'is_error',
        'prompt_used',
        'sent_at',
        'parent_message_id',
        'reactions',
        'confidence_score',
        'is_starred',
        'is_forwarded',
        'forwarded_from',
        'is_edited',
        'attachment_url',
        'attachment_type',
        'attachment_name',
        'attachment_size',
        'remote_id',
        'metadata',
        'transcription',
        'edited_body',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'is_approved' => 'boolean',
        'is_error' => 'boolean',
        'reactions' => 'array',
        'metadata' => 'array',
        'confidence_score' => 'integer',
        'is_starred' => 'boolean',
        'is_forwarded' => 'boolean',
        'forwarded_from' => 'integer',
        'is_edited' => 'boolean',
        'attachment_size' => 'integer',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'parent_message_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    public function readReceipts(): HasMany
    {
        return $this->hasMany(ReadReceipt::class);
    }
}