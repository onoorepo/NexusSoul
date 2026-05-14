<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SiliconFlowProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('siliconflow');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://api.siliconflow.com/v1/';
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
                'displayName' => $m['id'],
                'maxContextWindow' => null,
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
            ['id' => 'Pro/deepseek-ai/DeepSeek-V3', 'displayName' => 'DeepSeek V3 (SiliconFlow)', 'maxContextWindow' => 32000],
        ];
    }
}
