<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('openrouter');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://openrouter.ai/api/v1/';
    }

    protected function getAuthHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
            'HTTP-Referer' => config('app.url', 'https://yourdomain.com'),
            'X-Title' => config('app.name', 'NexusSoul'),
        ];
    }

    protected function getGenerateEndpoint(string $model): string
    {
        return 'chat/completions';
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        return 'embeddings';
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        return [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.7,
            'max_tokens' => $options['max_tokens'] ?? 4096,
        ];
    }

    protected function buildEmbeddingPayload(string $model, string $text): array
    {
        return [
            'model' => $model,
            'input' => $text,
        ];
    }

    protected function parseResponse(array $response, string $model): AiResponse
    {
        $choice = $response['choices'][0] ?? [];
        $content = $choice['message']['content'] ?? '';
        $usage = $response['usage'] ?? [];
        $tokensIn = $usage['prompt_tokens'] ?? 0;
        $tokensOut = $usage['completion_tokens'] ?? 0;

        $pricing = $this->getPricing($model);
        $costMicro = ($tokensIn / 1_000_000) * $pricing['input'] * 1_000_000 + ($tokensOut / 1_000_000) * $pricing['output'] * 1_000_000;

        return new AiResponse(
            content: $content,
            model: $model,
            provider: $this->getName(),
            tokensIn: $tokensIn,
            tokensOut: $tokensOut,
            latencyMs: 0,
            error: null,
            costMicroCents: $costMicro,
            raw: $response,
            finishReason: $choice['finish_reason'] ?? null,
            safetyRatings: []
        );
    }

    protected function parseEmbeddingResponse(array $response): array
    {
        return $response['data'][0]['embedding'] ?? [];
    }

    protected function parseModelsResponse(array $response): array
    {
        $models = $response['data'] ?? [];
        $result = [];
        foreach ($models as $m) {
            $result[] = [
                'id' => $m['id'],
                'displayName' => $m['name'] ?? $m['id'],
                'maxContextWindow' => $m['context_length'] ?? null,
                'modality' => 'text',
            ];
        }
        return $result;
    }

    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }

    public function getHealthStatus(): string
    {
        return $this->isAvailable() ? 'healthy' : 'unhealthy';
    }

    public function getDefaultModels(): array
    {
        return [
            ['id' => 'openai/gpt-4o', 'displayName' => 'GPT-4o (via OpenRouter)', 'maxContextWindow' => 128000],
            ['id' => 'anthropic/claude-3.5-sonnet', 'displayName' => 'Claude 3.5 Sonnet (via OpenRouter)', 'maxContextWindow' => 200000],
            ['id' => 'meta-llama/llama-3-70b-instruct', 'displayName' => 'Llama 3 70B (via OpenRouter)', 'maxContextWindow' => 8192],
        ];
    }

    private function getPricing(string $model): array
    {
        // Could fetch from OpenRouter pricing endpoint. Use safe defaults.
        return ['input' => 0, 'output' => 0];
    }
}
