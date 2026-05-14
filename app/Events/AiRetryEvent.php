<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AiRetryEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public string $conversationId;
    public string $originalModel;
    public string $fallbackModel;
    public int $attempt;
    public function __construct(string $conversationId, string $originalModel, string $fallbackModel, int $attempt)
    {
        $this->conversationId = $conversationId;
        $this->originalModel = $originalModel;
        $this->fallbackModel = $fallbackModel;
        $this->attempt = $attempt;
    }
    public function broadcastOn(): array
    {
        return [new \Illuminate\Broadcasting\Channel('nexus-retry')];
    }
}