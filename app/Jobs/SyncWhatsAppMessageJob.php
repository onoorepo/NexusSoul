<?php

namespace App\Jobs;

use App\Actions\MessageRouterAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncWhatsAppMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 120;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected array $payload,
        protected bool $isSync = false
    ) {}

    /**
     * Execute the job.
     */
    public function handle(MessageRouterAction $router)
    {
        try {
            Log::info('SyncWhatsAppMessageJob: Processing message ' . ($this->payload['id'] ?? 'unknown') . ($this->isSync ? ' [SYNC]' : ''));
            
            // The router handles saving the message, AI logic, and broadcasting events
            $router->handle([
                'event' => 'message',
                'payload' => $this->payload
            ], $this->isSync);
            
        } catch (\Exception $e) {
            Log::error('SyncWhatsAppMessageJob Error: ' . $e->getMessage(), [
                'payload' => $this->payload,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}
