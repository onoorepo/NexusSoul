<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    protected $fillable = [
        'phone_number',
        'secondary_phone',
        'whatsapp_id',
        'name',
        'email',
        'sensitivity_level',
        'engagement_mode',
        'metadata',
        'social_handles',
        'preferences',
        'character_traits',
        'events',
        'is_blocked',
        'notifications_muted',
        'memories',
        'rules',
        'notes',
    ];

    protected $casts = [
        'metadata' => 'array',
        'social_handles' => 'array',
        'preferences' => 'array',
        'character_traits' => 'array',
        'events' => 'array',
        'is_blocked' => 'boolean',
        'notifications_muted' => 'boolean',
        'memories' => 'array',
        'rules' => 'array',
        'notes' => 'array',
    ];

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(ContactRule::class)->orderBy('priority', 'desc');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ContactNote::class)->latest();
    }

    public function customFields(): HasMany
    {
        return $this->hasMany(ContactCustomField::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(ContactTag::class);
    }

    public function messages()
    {
        return $this->hasManyThrough(Message::class, Conversation::class);
    }

    public function memories()
    {
        return $this->hasMany(MemoryEmbeddingSync::class, 'entity_id', 'id')
            ->where('entity_type', 'contact_fact');
    }

    public function block()
    {
        $this->update(['is_blocked' => true]);
        $this->conversations()->update(['status' => 'archived']);
    }

    public function unblock()
    {
        $this->update(['is_blocked' => false]);
    }

    public function mute()
    {
        $this->update(['notifications_muted' => true]);
    }

    public function unmute()
    {
        $this->update(['notifications_muted' => false]);
    }

    // --- HELPERS ---

    public function getSocialHandle(string $platform): ?string
    {
        if (!is_array($this->social_handles)) {
            return null;
        }
        return $this->social_handles[$platform] ?? null;
    }

    public function getPreference(string $key, mixed $default = null): mixed
    {
        if (!is_array($this->preferences)) {
            return $default;
        }
        return $this->preferences[$key] ?? $default;
    }

    public function getTrait(string $key, mixed $default = null): mixed
    {
        if (!is_array($this->character_traits)) {
            return $default;
        }
        return $this->character_traits[$key] ?? $default;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?? $this->phone_number;
    }

    public function getWhatsappNumberAttribute(): string
    {
        if (!$this->whatsapp_id) return 'N/A';
        $parts = explode('@', $this->whatsapp_id);
        return $parts[0] ?? 'N/A';
    }
}