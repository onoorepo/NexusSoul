<?php

namespace App\Services;

use App\Services\AiHubOrchestratorService;
use App\Events\AiRetryEvent;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;

class AiRetryService
{
    protected AiHubOrchestratorService $orchestrator;
    protected int $maxRetries;
    protected string $defaultProvider;
    protected string $defaultModel;

    public function __construct(AiHubOrchestratorService $orchestrator)
    {
        $this->orchestrator = $orchestrator;
        $this->maxRetries = config('services.ai.retry_attempts', 3);
        $this->defaultProvider = config('ai-hub.default_provider', 'google_gemini');
        $this->defaultModel = config('ai-hub.default_model', 'gemini-2.5-flash');
    }

    /**
     * Generate content with automatic retry and multi-provider fallback on transient errors.
     * Uses the AiHubOrchestrator's fallback chain mechanism.
     *
     * @param array $messages Array of ['role' => 'user'|'assistant'|'system', 'content' => string]
     * @param string $source Source identifier for logging
     * @param int|null $taskId Optional task ID
     * @param string|null $chainName Optional named fallback chain from config
     * @return array ['result' => AiResponse, 'retries' => int, 'finalProvider' => string, 'finalModel' => string]
     */
    public function generateWithRetry(
        array $messages,
        string $source = 'system',
        ?int $taskId = null,
        ?string $chainName = null
    ): array {
        $attempts = 0;
        $lastError = null;
        $sessionId = null;

        while ($attempts < $this->maxRetries) {
            $attempts++;
            Log::info("AiRetryService: Attempt {$attempts} - executing via AiHubOrchestrator (chain: " . ($chainName ?? 'default') . ") for {$source}");

            try {
                $result = $this->orchestrator->execute(
                    $messages,
                    null, // provider - use chain
                    null, // model - use chain defaults
                    $chainName,
                    [],
                    $sessionId ??= $this->orchestrator->generateSessionId()
                );

                if ($result->isSuccess()) {
                    Log::info("AiRetryService: Success on attempt {$attempts} using {$result->provider}/{$result->model}");
                    return [
                        'result' => $result,
                        'retries' => $attempts - 1,
                        'finalProvider' => $result->provider,
                        'finalModel' => $result->model,
                    ];
                }

                $lastError = $result->error;
                $httpCode = $result->httpCode ?? 0;

                // Check if error is transient (retryable)
                if (!$this->isTransientError($result->error, $httpCode) || $attempts >= $this->maxRetries) {
                    Log::error("AiRetryService: Non-transient error or max retries reached. Error: {$result->error}");
                    break;
                }

                Log::warning("AiRetryService: Transient error on attempt {$attempts}: {$result->error}. Will retry...");

                // Dispatch retry event for UI feedback
                if ($taskId) {
                    $task = \App\Models\AgentTask::find($taskId);
                    if ($task) {
                        $conversationId = $task->conversation_id;
                        Event::dispatch(new AiRetryEvent(
                            $conversationId ?? 'unknown',
                            $result->provider . '/' . $result->model,
                            'next-in-chain',
                            $attempts + 1
                        ));
                    }
                }

                // Exponential backoff before next attempt
                $delay = pow(2, $attempts);
                sleep($delay);

            } catch (\Exception $e) {
                $lastError = $e->getMessage();
                Log::error("AiRetryService: Exception on attempt {$attempts}: " . $e->getMessage());
                
                if ($attempts >= $this->maxRetries) {
                    break;
                }
                
                sleep(pow(2, $attempts));
            }
        }

        // All retries exhausted
        Log::error("AiRetryService: All retries failed. Final error: {$lastError}");
        return [
            'result' => new AiResponse(
                content: '',
                model: 'unknown',
                provider: 'none',
                tokensIn: 0,
                tokensOut: 0,
                latencyMs: 0,
                error: $lastError ?? 'All retry attempts exhausted',
                raw: []
            ),
            'retries' => $attempts - 1,
            'finalProvider' => null,
            'finalModel' => null,
        ];
    }

    /**
     * Determine if an error is transient (worth retrying)
     */
    protected function isTransientError(string $error, int $httpCode): bool
    {
        // HTTP 429 (rate limit), 503 (unavailable), 500 series
        if (in_array($httpCode, [429, 500, 502, 503, 504])) {
            return true;
        }

        // Common transient error patterns
        $transientPatterns = [
            'rate limit',
            'quota exceeded',
            'server error',
            'service unavailable',
            'temporarily unavailable',
            'network error',
            'connection',
            'timeout',
            'high demand',
            'try again',
        ];

        $lowerError = strtolower($error);
        foreach ($transientPatterns as $pattern) {
            if (str_contains($lowerError, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
