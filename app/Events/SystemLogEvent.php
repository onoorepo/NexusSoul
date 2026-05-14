<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SystemLogEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;
    public $progress;
    public $actionType;
    public $actionId;
    public $estimatedDuration;
    public $timestamp;

    public function __construct(
        $message,
        $progress = 100,
        $actionType = null,
        $actionId = null,
        $estimatedDuration = null
    ) {
        $this->message = $message;
        $this->progress = $progress;
        $this->actionType = $actionType;
        $this->actionId = $actionId;
        $this->estimatedDuration = $estimatedDuration;
        $this->timestamp = now()->toISOString();
    }

    public function broadcastOn()
    {
        return new Channel('system');
    }

    public function broadcastAs()
    {
        return 'SystemLogEvent';
    }
}
