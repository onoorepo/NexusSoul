<?php

namespace App\Jobs;

use App\Services\AiHubOrchestratorService;
use App\Services\AiModelSyncService;
use App\Services\AiAuditLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * ProcessAiRequest — Asynchronous AI generation via queue.
 *
 * Dispatch this job to offload AI generation to a queue worker.
 */
class ProcessAiRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [1, 2, 4];

    public function __construct(
        public array $messages,
        public ?string $provider = null,
        public ?string $model = null,
        public ?string $sessionId = null,
        public array $options = []
    ) {}

    public function handle(AiHubOrchestratorService $orchestrator)
    {
        $response = $orchestrator->execute(
            $this->messages,
            $this->provider,
            $this->model,
            null,
            $this->options,
            $this->sessionId
        );

        if ($response->error) {
            Log::error("ProcessAiRequest failed: {$response->error}");
            throw new \RuntimeException($response->error);
        }

        // Emit event or broadcast result could be added here
        Log::info("ProcessAiRequest completed for provider: {$this->provider}, model: {$this->model}");
    }
}
