<?php

namespace App\Jobs;

use App\Services\AiModelSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * SyncProviderModels — Daily sync of AI model lists from providers to database.
 */
class SyncProviderModels implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300; // 5 minutes

    public function __construct(public ?string $providerSlug = null) {}

    public function handle(AiModelSyncService $syncService)
    {
        if ($this->providerSlug) {
            $count = $syncService->syncProviderModels($this->providerSlug);
            Log::info("AiModelSync: Synced {$count} models for {$this->providerSlug}");
        } else {
            $results = $syncService->syncAllProviders();
            foreach ($results as $provider => $count) {
                Log::info("AiModelSync: Provider {$provider} synced {$count} models");
            }
        }
    }
}
