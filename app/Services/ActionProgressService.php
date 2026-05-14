<?php

namespace App\Services;

use App\Events\SystemLogEvent;
use Illuminate\Support\Str;

class ActionProgressService
{
    protected array $actions = [];

    public function startAction(string $type, string $description, ?float $estimatedDuration = null): string
    {
        $actionId = (string) Str::uuid();
        
        $tracker = new ActionTracker(
            $actionId,
            $type,
            $description,
            $estimatedDuration
        );
        
        $this->actions[$actionId] = $tracker;
        
        $this->broadcastProgress($tracker, 0, $description);
        
        return $actionId;
    }

    public function updateProgress(string $actionId, int $percent, ?string $detail = null): void
    {
        if (!isset($this->actions[$actionId])) {
            return;
        }
        
        $tracker = $this->actions[$actionId];
        $tracker->percent = $percent;
        $tracker->detail = $detail;
        
        $this->broadcastProgress($tracker, $percent, $detail ?? $tracker->description);
    }

    public function completeAction(string $actionId): void
    {
        if (!isset($this->actions[$actionId])) {
            return;
        }
        
        $tracker = $this->actions[$actionId];
        $tracker->percent = 100;
        
        $this->broadcastProgress($tracker, 100, 'Completed: ' . $tracker->description);
        
        unset($this->actions[$actionId]);
    }

    public function failAction(string $actionId, string $error = 'Action failed'): void
    {
        if (!isset($this->actions[$actionId])) {
            return;
        }
        
        $tracker = $this->actions[$actionId];
        $tracker->percent = 0;
        
        event(new SystemLogEvent(
            'Failed: ' . $tracker->description . ' - ' . $error,
            0,
            $tracker->type,
            $tracker->actionId,
            null
        ));
        
        unset($this->actions[$actionId]);
    }

    public function getActiveActions(): array
    {
        return array_map(fn($tracker) => $tracker->toArray(), $this->actions);
    }

    public function getAction(string $actionId): ?array
    {
        return $this->actions[$actionId]->toArray() ?? null;
    }

    protected function broadcastProgress(ActionTracker $tracker, int $percent, string $message): void
    {
        event(new SystemLogEvent(
            $message,
            $percent,
            $tracker->type,
            $tracker->actionId,
            $tracker->estimatedDuration
        ));
    }

    public function cancelAction(string $actionId): bool
    {
        if (!isset($this->actions[$actionId])) {
            return false;
        }
        
        $tracker = $this->actions[$actionId];
        
        event(new SystemLogEvent(
            'Cancelled: ' . $tracker->description,
            0,
            $tracker->type,
            $tracker->actionId,
            null
        ));
        
        unset($this->actions[$actionId]);
        
        return true;
    }
}