<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HuggingFaceProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('huggingface');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://api.huggingface.co/';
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
        // HuggingFace inference API: /api/models/{model}/text-generation
        return "api/models/{$model}/text-generation";
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        return "api/models/{$model}/feature-extraction";
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        // Flatten messages to simple text prompt for HF
        $prompt = '';
        foreach ($messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'Assistant' : 'User';
            $prompt .= "{$role}: {$msg['content']}\n";
        }
        $prompt .= 'Assistant:';
        return [
            'inputs' => $prompt,
            'parameters' => [
                'max_new_tokens' => $options['max_tokens'] ?? 512,
                'temperature' => $options['temperature'] ?? 0.7,
            ],
        ];
    }

    protected function buildEmbeddingPayload(string $model, string $text): array
    {
        return [
            'inputs' => $text,
        ];
    }

    protected function parseResponse(array $response, string $model): AiResponse
    {
        // HF text-generation returns array of generated_text
        if (isset($response[0]['generated_text'])) {
            $full = $response[0]['generated_text'];
            // Extract assistant's reply (after last 'Assistant:')
            $parts = explode('Assistant:', $full);
            $content = trim(end($parts));
        } else {
            $content = $response['generated_text'] ?? '';
        }

        // Token counts not directly provided; approximate
        $tokensIn = is_array($response[0]['generated_text'] ?? null) ? 0 : 0;
        $tokensOut = 0;

        return new AiResponse(
            content: $content,
            model: $model,
            provider: $this->getName(),
            tokensIn: 0,
            tokensOut: 0,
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
        // HuggingFace returns either array of floats or array of arrays
        if (isset($response[0])) {
            // If batch response, return first
            if (is_array($response[0])) {
                return $response[0];
            }
            // Or if object with array property
            if (isset($response[0][0])) {
                return $response[0];
            }
        }
        // Or direct vector
        if (is_array($response) && array_is_list($response)) {
            return $response;
        }
        return [];
    }

    protected function parseModelsResponse(array $response): array
    {
        // HuggingFace models list API returns many fields. We'll filter for text-generation
        $models = $response ?? [];
        if (!is_array($models)) return [];
        $result = [];
        foreach ($models as $m) {
            if (isset($m['modelId']) && str_contains($m['modelId'], 'text-generation')) {
                $result[] = [
                    'id' => $m['modelId'],
                    'displayName' => $m['modelId'],
                    'maxContextWindow' => $m['settings']['max_length'] ?? null,
                    'modality' => 'text',
                ];
            }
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
            ['id' => 'meta-llama/Llama-2-70b-chat-hf', 'displayName' => 'Llama 2 70B Chat', 'maxContextWindow' => 4096],
            ['id' => 'google/gemma-7b-it', 'displayName' => 'Gemma 7B IT', 'maxContextWindow' => 8192],
        ];
    }
}
