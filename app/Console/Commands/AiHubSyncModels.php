<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AiModelSyncService;

class AiHubSyncModels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ai-hub:sync-models';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync AI models from all providers to the database';

    /**
     * Execute the console command.
     */
    public function handle(AiModelSyncService $syncService)
    {
        $this->info('Starting AI model synchronization...');

        $results = $syncService->syncAllProviders();

        $totalSynced = 0;
        foreach ($results as $provider => $count) {
            $this->info("  - {$provider}: {$count} model(s) synced");
            $totalSynced += $count;
        }

        $this->info("Total models synced: {$totalSynced}");

        return 0;
    }
}