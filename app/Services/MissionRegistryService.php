<?php

namespace App\Services;

use App\Models\MissionRegistry;
use Illuminate\Support\Facades\Log;

class MissionRegistryService
{
    /**
     * Log a mission event to the registry.
     */
    public function log(int $taskId, string $type, string $message, array $metadata = []): void
    {
        MissionRegistry::create([
            'task_id'    => $taskId,
            'event_type' => strtoupper($type), // INFO, ERROR, SYSTEM, ADMIN
            'message'    => $message,
            'metadata'   => $metadata
        ]);

        Log::info("Mission Registry [Task #{$taskId}]: [{$type}] {$message}");
    }
}
