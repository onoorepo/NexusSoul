<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CloudflareAiProvider extends BaseAiProvider
{
    protected string $apiKey;
    protected string $accountId;

    public function __construct(string $accountId, string $apiKey)
    {
        parent::__construct('cloudflare');
        $this->accountId = $accountId;
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/ai/";
    }

    protected function getAuthHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ];
    }

    protected function getGenerateEndpoint(string $model): string
    {
        return 'run/' . $model;
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        return 'run/' . $model; // depends on model
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        // Cloudflare AI expects messages in a simple format
        $prompt = '';
        foreach ($messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'Assistant' : 'User';
            $prompt .= "{$role}: {$msg['content']}\n";
        }
        $prompt .= 'Assistant:';
        return [
            'prompt' => $prompt,
            'stream' => false,
        ];
    }

    protected function buildEmbeddingPayload(string $model, string $text): array
    {
        return [
            'text' => $text,
        ];
    }

    protected function parseResponse(array $response, string $model): AiResponse
    {
        $content = $response['result']['response'] ?? '';
        $tokensIn = 0;
        $tokensOut = 0;

        return new AiResponse(
            content: $content,
            model: $model,
            provider: $this->getName(),
            tokensIn: $tokensIn,
            tokensOut: $tokensOut,
            latencyMs: 0,
            error: null,
            costMicroCents: 0,
            raw: $response,
            finishReason: null,
            safetyRatings: []
        );
    }

    protected function parseEmbeddingResponse(array $response): array
    {
        return $response['result'][0] ?? [];
    }

    protected function parseModelsResponse(array $response): array
    {
        // Cloudflare AI models endpoint returns result as list
        $models = $response['result'] ?? [];
        $result = [];
        foreach ($models as $m) {
            $result[] = [
                'id' => $m['name'],
                'displayName' => $m['name'],
                'maxContextWindow' => $m['context_length'] ?? null,
                'modality' => $m['type'] ?? 'text',
            ];
        }
        return $result;
    }

    public function isAvailable(): bool
    {
        return !empty($this->apiKey) && !empty($this->accountId);
    }

    public function getHealthStatus(): string
    {
        return $this->isAvailable() ? 'healthy' : 'unhealthy';
    }

    public function getDefaultModels(): array
    {
        return [
            ['id' => '@cf/meta/llama-3.1-8b-instruct', 'displayName' => 'Llama 3.1 8B (Cloudflare)', 'maxContextWindow' => 128000],
            ['id' => '@cf/meta/llama-3-70b-instruct', 'displayName' => 'Llama 3 70B (Cloudflare)', 'maxContextWindow' => 32000],
        ];
    }
}
