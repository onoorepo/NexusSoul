<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use App\Models\AiModelCapabilities;
use App\Models\AiError;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

abstract class BaseAiProvider implements AiProviderInterface
{
    protected string $providerName;
    protected array $modelsCache = [];
    protected int $cacheTtlSeconds = 3600; // 1 hour

    public function __construct(string $providerName)
    {
        $this->providerName = $providerName;
    }

    abstract protected function getBaseUrl(): string;
    abstract protected function getAuthHeaders(): array;
    abstract protected function buildRequestPayload(string $model, array $messages, array $options): array;
    abstract protected function parseResponse(array $response, string $model): AiResponse;
    abstract protected function parseModelsResponse(array $response): array;

    public function getName(): string
    {
        return $this->providerName;
    }

    public function getSupportedModels(): array
    {
        return array_column($this->listModels(), 'id');
    }

    /**
     * Main entry point: generate content with retry logic.
     */
    public function generateContent(string $model, array $messages, array $options = []): AiResponse
    {
        $start = microtime(true);
        $payload = $this->buildRequestPayload($model, $messages, $options);

        $maxRetries = $options['max_retries'] ?? 3;
        $retryDelay = $options['retry_delay'] ?? 1; // seconds

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::withHeaders($this->getAuthHeaders())
                    ->timeout($options['timeout'] ?? 30)
                    ->post($this->getBaseUrl() . $this->getGenerateEndpoint($model), $payload);

                $latency = (int)((microtime(true) - $start) * 1000);

                if ($response->successful()) {
                    return $this->parseResponse($response->json(), $model)->withLatency($latency);
                }

                $status = $response->status();
                $body = $response->json();
                $errorMsg = $body['error']['message'] ?? ($body['error'] ?? $response->body());

                $error = new AiError(
                    message: $errorMsg,
                    httpCode: $status,
                    type: AiError::classify($status, $errorMsg),
                    provider: $this->providerName,
                    model: $model
                );

                // Determine if we should retry
                if ($this->shouldRetry($status, $errorMsg, $attempt, $maxRetries)) {
                    Log::warning("AiProvider [{$this->providerName}]: Retry {$attempt}/{$maxRetries} for model {$model}. Error: {$errorMsg}");
                    sleep($retryDelay * $attempt); // simple backoff
                    continue;
                }

                return new AiResponse(
                    content: '',
                    model: $model,
                    provider: $this->providerName,
                    tokensIn: 0,
                    tokensOut: 0,
                    latencyMs: $latency,
                    error: $errorMsg,
                    raw: $response->json()
                );

            } catch (\Exception $e) {
                if ($attempt < $maxRetries) {
                    Log::warning("AiProvider [{$this->providerName}]: Exception on attempt {$attempt}, retrying: " . $e->getMessage());
                    sleep($retryDelay * $attempt);
                    continue;
                }
                $latency = (int)((microtime(true) - $start) * 1000);
                return new AiResponse(
                    content: '',
                    model: $model,
                    provider: $this->providerName,
                    tokensIn: 0,
                    tokensOut: 0,
                    latencyMs: $latency,
                    error: $e->getMessage(),
                    raw: []
                );
            }
        }

        // Should not reach here normally
        return new AiResponse(
            content: '',
            model: $model,
            provider: $this->providerName,
            tokensIn: 0,
            tokensOut: 0,
            latencyMs: (int)((microtime(true) - $start) * 1000),
            error: 'Max retries exceeded',
            raw: []
        );
    }

    /**
     * Generate embedding with retry.
     */
    public function getEmbedding(string $model, string $text): array
    {
        $start = microtime(true);
        $url = $this->getBaseUrl() . $this->getEmbeddingEndpoint($model);
        $payload = $this->buildEmbeddingPayload($model, $text);

        try {
            $response = Http::withHeaders($this->getAuthHeaders())
                ->timeout(15)
                ->post($url, $payload);

            if ($response->successful()) {
                $vector = $this->parseEmbeddingResponse($response->json());
                $latency = (int)((microtime(true) - $start) * 1000);
                Log::debug("AiProvider [{$this->providerName}]: Embedding latency {$latency}ms");
                return $vector;
            }

            $errorMsg = $response->json()['error']['message'] ?? $response->body();
            Log::error("AiProvider [{$this->providerName}]: Embedding failed: {$errorMsg}");
            return [];
        } catch (\Exception $e) {
            Log::error("AiProvider [{$this->providerName}]: Embedding exception: " . $e->getMessage());
            return [];
        }
    }

    /**
     * List models, using TTL cache to avoid rate limits.
     */
    public function listModels(): array
    {
        $cacheKey = "aihub:provider:{$this->providerName}:models";

        return Cache::remember($cacheKey, $this->cacheTtlSeconds, function () {
            try {
                $url = $this->getBaseUrl() . $this->getModelsEndpoint();
                $response = Http::withHeaders($this->getAuthHeaders())
                    ->timeout(15)
                    ->get($url);

                if ($response->successful()) {
                    return $this->parseModelsResponse($response->json());
                }

                Log::error("AiProvider [{$this->providerName}]: Failed to fetch models, HTTP " . $response->status());
                return $this->getDefaultModels();
            } catch (\Exception $e) {
                Log::error("AiProvider [{$this->providerName}]: Models list exception: " . $e->getMessage());
                return $this->getDefaultModels();
            }
        });
    }

    public function getCapabilities(string $model): ?AiModelCapabilities
    {
        $models = $this->listModels();
        foreach ($models as $m) {
            if ($m['id'] === $model) {
                return new AiModelCapabilities(
                    modelId: $model,
                    displayName: $m['displayName'] ?? $model,
                    maxContextWindow: $m['maxContextWindow'] ?? null,
                    modality: $m['modality'] ?? null,
                    pricing: $m['pricing'] ?? null
                );
            }
        }
        return null;
    }

    abstract public function isAvailable(): bool;

    abstract public function getHealthStatus(): string;

    // --- Methods to be implemented/sub-overridden by concrete providers ---

    /**
     * Get the endpoint path for content generation (e.g., '/v1/chat/completions').
     */
    abstract protected function getGenerateEndpoint(string $model): string;

    /**
     * Get the endpoint path for embeddings.
     */
    abstract protected function getEmbeddingEndpoint(string $model): string;

    /**
     * Get the endpoint path for listing models.
     */
    protected function getModelsEndpoint(): string
    {
        return 'models';
    }

    /**
     * Build embedding request payload.
     */
    abstract protected function buildEmbeddingPayload(string $model, string $text): array;

    /**
     * Parse embedding response to extract vector.
     */
    abstract protected function parseEmbeddingResponse(array $response): array;

    /**
     * Decide if a failed request should be retried.
     */
    protected function shouldRetry(int $status, string $error, int $attempt, int $max): bool
    {
        if ($attempt >= $max) return false;
        return in_array($status, [429, 500, 502, 503, 504]) ||
               str_contains(strtolower($error), 'rate limit') ||
               str_contains(strtolower($error), 'try again') ||
               str_contains(strtolower($error), 'temporarily');
    }

    /**
     * Fallback model list if API call fails.
     */
    abstract public function getDefaultModels(): array;

    /**
     * Helper: extend AiResponse with latency after construction.
     */
    protected function withLatency(AiResponse $response, int $latency): AiResponse
    {
        // Since AiResponse is readonly, we create a new instance
        return new AiResponse(
            content: $response->content,
            model: $response->model,
            provider: $response->provider,
            tokensIn: $response->tokensIn,
            tokensOut: $response->tokensOut,
            latencyMs: $latency,
            error: $response->error,
            costMicroCents: $response->costMicroCents,
            raw: $response->raw,
            finishReason: $response->finishReason,
            safetyRatings: $response->safetyRatings
        );
    }
}
