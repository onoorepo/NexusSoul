<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\AutoSyncJob;

class StartAutoSync extends Command
{
    protected $signature = 'auto-sync:start';
    protected $description = 'Start the continuous WhatsApp auto-sync background job (10s interval)';

    public function handle()
    {
        $this->info('Dispatching initial AutoSyncJob...');
        
        AutoSyncJob::dispatch();
        
        $this->info('AutoSyncJob dispatched. It will run every 10 seconds indefinitely.');
        $this->info('Make sure you have a queue worker running: php artisan queue:work --tries=3');
        
        return 0;
    }
}
