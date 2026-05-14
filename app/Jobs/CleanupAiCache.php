<?php

namespace App\Jobs;

use App\Services\AiCacheManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * CleanupAiCache — Periodic cleanup of stale AI cache entries.
 *
 * Note: Individual keys expire via Redis TTL; this job ensures
 * the total entries stay under the configured limit by evicting oldest.
 */
class CleanupAiCache implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $timeout = 120;

    public function __construct() {}

    public function handle(AiCacheManager $cache)
    {
        // Just trigger enforceSizeLimit; could be smarter
        $cache->enforceSizeLimit();
        Log::info('AiCache cleanup completed');
    }
}
