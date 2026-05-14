<?php

namespace App\Listeners;

use App\Events\GeminiKeyRotated;
use App\Services\MissionRegistryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class UpdateTaskOnKeyRotation
{
    public function __construct(protected MissionRegistryService $registry) {}

    /**
     * Handle the event.
     */
    public function handle(GeminiKeyRotated $event): void
    {
        if ($event->taskId) {
            $this->registry->log(
                $event->taskId, 
                'SYSTEM', 
                "⚠️ API Key Exhausted (Slot {$event->slot}). Automatically rotating to next key. Task will resume in 2s.",
                ['error' => $event->error]
            );
        }
    }
}
