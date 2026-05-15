<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnthropicProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('anthropic');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://api.anthropic.com/v1/';
    }

    protected function getAuthHeaders(): array
    {
        return [
            'x-api-key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'anthropic-version' => '2023-06-01',
        ];
    }

    protected function getGenerateEndpoint(string $model): string
    {
        return 'messages';
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        // Anthropic does not have public embeddings API (uses separate)
        throw new \RuntimeException('Embeddings not supported by Anthropic provider');
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        // Convert messages: separate system message from user/assistant
        $systemPrompt = '';
        $filtered = [];
        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $systemPrompt = $msg['content'];
            } else {
                $filtered[] = $msg;
            }
        }
        $payload = [
            'model' => $model,
            'messages' => $filtered,
            'max_tokens' => $options['max_tokens'] ?? 4096,
        ];
        if ($systemPrompt) $payload['system'] = $systemPrompt;
        if (isset($options['temperature'])) $payload['temperature'] = $options['temperature'];
        return $payload;
    }

    protected function buildEmbeddingPayload(string $model, string $text): array
    {
        throw new \RuntimeException('Embeddings not supported');
    }

    protected function parseResponse(array $response, string $model): AiResponse
     {
         $content = '';
         $toolCalls = [];

         foreach ($response['content'] ?? [] as $contentBlock) {
             if ($contentBlock['type'] === 'text') {
                 $content .= $contentBlock['text'];
             } elseif ($contentBlock['type'] === 'tool_use') {
                 $toolCalls[] = [
                     'name' => $contentBlock['name'] ?? '',
                     'arguments' => json_decode($contentBlock['input'] ?? '{}', true) ?? [],
                 ];
             }
         }

         $usage = $response['usage'] ?? [];
         $tokensIn = $usage['input_tokens'] ?? 0;
         $tokensOut = $usage['output_tokens'] ?? 0;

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
             finishReason: $response['stop_reason'] ?? null,
             safetyRatings: [],
             toolCalls: $toolCalls
         );
     }

    protected function parseEmbeddingResponse(array $response): array
    {
        return [];
    }

    protected function parseModelsResponse(array $response): array
    {
        // Anthropic models endpoint: GET /v1/models returns {data: [{id, display_name?}]}
        $models = $response['data'] ?? [];
        $result = [];
        foreach ($models as $m) {
            $result[] = [
                'id' => $m['id'],
                'displayName' => $m['display_name'] ?? $m['id'],
                'maxContextWindow' => $m['context_window'] ?? null,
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
            ['id' => 'claude-3-5-sonnet-20240620', 'displayName' => 'Claude 3.5 Sonnet', 'maxContextWindow' => 200000],
            ['id' => 'claude-3-opus-20240229', 'displayName' => 'Claude 3 Opus', 'maxContextWindow' => 200000],
            ['id' => 'claude-3-haiku-20240307', 'displayName' => 'Claude 3 Haiku', 'maxContextWindow' => 200000],
        ];
    }

    private function getPricing(string $model): array
    {
        $prices = [
            'claude-3-5-sonnet-20240620' => ['input' => 3.00, 'output' => 15.00],
            'claude-3-opus-20240229' => ['input' => 15.00, 'output' => 75.00],
            'claude-3-haiku-20240307' => ['input' => 0.25, 'output' => 1.25],
        ];
        return $prices[$model] ?? ['input' => 0, 'output' => 0];
    }
}
