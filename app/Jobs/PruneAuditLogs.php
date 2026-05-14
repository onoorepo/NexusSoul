<?php

namespace App\Jobs;

use App\Services\AiAuditLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * PruneAuditLogs — Remove audit logs older than retention period.
 */
class PruneAuditLogs implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $timeout = 180;

    public function __construct(public ?int $retentionDays = null) {}

    public function handle(AiAuditLogger $logger)
    {
        $deleted = $logger->purgeOldLogs($this->retentionDays);
        Log::info("Pruned {$deleted} old AI audit log entries");
    }
}
