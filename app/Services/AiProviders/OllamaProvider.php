<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OllamaProvider extends BaseAiProvider
{
    protected string $baseUrl;
    protected ?string $apiKey = null; // Optional basic auth

    public function __construct(string $baseUrl = 'http://localhost:11434', ?string $apiKey = null)
    {
        parent::__construct('ollama');
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return $this->baseUrl . '/';
    }

    protected function getAuthHeaders(): array
    {
        return $this->apiKey ? [
            'Authorization' => 'Basic ' . base64_encode(':' . $this->apiKey),
        ] : [];
    }

    protected function getGenerateEndpoint(string $model): string
    {
        return 'api/generate';
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        return 'api/embeddings';
    }

    protected function getModelsEndpoint(): string
    {
        return 'api/tags';
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        // Convert messages to a single prompt
        $prompt = '';
        foreach ($messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'Assistant' : 'User';
            $prompt .= "{$role}: {$msg['content']}\n";
        }
        $prompt .= 'Assistant:';
        return [
            'model' => $model,
            'prompt' => $prompt,
            'stream' => false,
        ];
    }

    protected function buildEmbeddingPayload(string $model, string $text): array
    {
        return [
            'model' => $model,
            'prompt' => $text,
        ];
    }

    protected function parseResponse(array $response, string $model): AiResponse
    {
        $content = $response['response'] ?? '';
        // Token counts not provided by Ollama directly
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
            costMicroCents: 0, // local, free
            raw: $response,
            finishReason: null,
            safetyRatings: []
        );
    }

    protected function parseEmbeddingResponse(array $response): array
    {
        return $response['embedding'] ?? [];
    }

    protected function parseModelsResponse(array $response): array
    {
        // GET /api/tags returns {models: [...]}
        $models = $response['models'] ?? [];
        $result = [];
        foreach ($models as $m) {
            $result[] = [
                'id' => $m['name'],
                'displayName' => $m['name'],
                'maxContextWindow' => $m['details']['context_length'] ?? null,
                'modality' => 'text',
            ];
        }
        return $result;
    }

    public function isAvailable(): bool
    {
        // Could ping /api/tags to check; assume true if base URL set
        return true;
    }

    public function getHealthStatus(): string
    {
        try {
            $resp = Http::timeout(2)->get($this->baseUrl . '/api/tags');
            return $resp->successful() ? 'healthy' : 'degraded';
        } catch (\Exception $e) {
            return 'unhealthy';
        }
    }

    public function getDefaultModels(): array
    {
        return [
            ['id' => 'llama3:70b', 'displayName' => 'Llama 3 70B (local)', 'maxContextWindow' => 8192],
            ['id' => 'mistral:7b', 'displayName' => 'Mistral 7B (local)', 'maxContextWindow' => 8192],
        ];
    }
}
