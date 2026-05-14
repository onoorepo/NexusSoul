<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        // Process scheduled messages each minute
        $schedule->command('messages:schedule-process')->everyMinute();

        // Auto-sync is a self-rescheduling job - start it once manually:
        // php artisan auto-sync:start
        // No need to schedule here; it will loop every 10 seconds indefinitely.

        // AI Hub scheduled jobs
        $schedule->command('ai-hub:sync-models')->dailyAt('03:00');
        $schedule->job(new \App\Jobs\CleanupAiCache())->hourly();
        $schedule->job(new \App\Jobs\PruneAuditLogs())->weeklyOn(1, '00:00'); // Monday midnight
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
    }
}
