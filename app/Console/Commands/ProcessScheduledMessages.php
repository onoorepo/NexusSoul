<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ScheduledMessage;
use App\Jobs\SendScheduledMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProcessScheduledMessages extends Command
{
    protected $signature = 'messages:schedule-process';
    protected $description = 'Process pending scheduled messages and dispatch them';

    public function handle()
    {
        $now = Carbon::now();
        $due = ScheduledMessage::where('status', 'pending')
            ->where('scheduled_at', '<=', $now)
            ->with(['conversation', 'user'])
            ->limit(50) // Process in batches
            ->get();

        $count = $due->count();
        if ($count === 0) {
            $this->info('No scheduled messages due.');
            return 0;
        }

        $this->info("Dispatching {$count} scheduled messages...");

        foreach ($due as $scheduled) {
            try {
                // Dispatch job individually to respect tries/timeout per message
                SendScheduledMessage::dispatch($scheduled->id)->onQueue('scheduled');
                Log::info("Scheduled message ID {$scheduled->id} queued for send.");
            } catch (\Exception $e) {
                Log::error("Failed to queue scheduled message ID {$scheduled->id}: " . $e->getMessage());
            }
        }

        $this->info("Done. {$count} jobs dispatched to 'scheduled' queue.");
        return 0;
    }
}
