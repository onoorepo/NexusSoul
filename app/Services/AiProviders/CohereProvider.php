<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CohereProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('cohere');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://api.cohere.ai/v1/';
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
        return 'chat';
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        return 'embed';
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        // Cohere expects 'message' and optional 'chat_history' but supports messages-style too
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
            'texts' => [$text],
            'input_type' => 'search_document',
        ];
    }

    protected function parseResponse(array $response, string $model): AiResponse
    {
        $content = $response['text'] ?? '';
        $tokensIn = $response['meta']['billed_units']['input_tokens'] ?? 0;
        $tokensOut = $response['meta']['billed_units']['output_tokens'] ?? 0;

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
            finishReason: null,
            safetyRatings: []
        );
    }

    protected function parseEmbeddingResponse(array $response): array
    {
        return $response['embeddings'][0] ?? [];
    }

    protected function parseModelsResponse(array $response): array
    {
        // Cohere /v1/models returns {models: [...]}
        $models = $response['models'] ?? [];
        $result = [];
        foreach ($models as $m) {
            $result[] = [
                'id' => $m['name'],
                'displayName' => $m['name'],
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
            ['id' => 'command-r-plus', 'displayName' => 'Command R+', 'maxContextWindow' => 128000],
            ['id' => 'command-r', 'displayName' => 'Command R', 'maxContextWindow' => 128000],
        ];
    }

    private function getPricing(string $model): array
    {
        $prices = [
            'command-r-plus' => ['input' => 3.00, 'output' => 15.00],
            'command-r' => ['input' => 0.50, 'output' => 1.50],
        ];
        return $prices[$model] ?? ['input' => 0, 'output' => 0];
    }
}
