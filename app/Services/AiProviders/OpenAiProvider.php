<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use App\Models\AiModelCapabilities;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('openai');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://api.openai.com/v1/';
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
        $payload = [
            'model' => $model,
            'messages' => $messages,
        ];
        if (isset($options['temperature'])) $payload['temperature'] = $options['temperature'];
        if (isset($options['max_tokens'])) $payload['max_tokens'] = $options['max_tokens'];
        return $payload;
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

         // Parse tool calls (OpenAI format: tool_calls array in message)
         $toolCalls = [];
         foreach ($choice['message']['tool_calls'] ?? [] as $toolCall) {
             if (($toolCall['type'] ?? '') === 'function') {
                 $toolCalls[] = [
                     'name' => $toolCall['function']['name'] ?? '',
                     'arguments' => json_decode($toolCall['function']['arguments'] ?? '{}', true) ?? [],
                 ];
             }
         }

         // OpenAI pricing: per 1M tokens in cents
         // Example: gpt-4o ~ $2.50/1M input, $10.00/1M output (adjust per model)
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
             safetyRatings: [],
             toolCalls: $toolCalls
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
                'maxContextWindow' => $m['context_window'] ?? null,
                'modality' => $m['capabilities']['modalities'][0] ?? 'text',
                'pricing' => null, // dynamic pricing can be added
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
            ['id' => 'gpt-4o', 'displayName' => 'GPT-4o', 'maxContextWindow' => 128000, 'modality' => 'multimodal'],
            ['id' => 'gpt-4o-mini', 'displayName' => 'GPT-4o Mini', 'maxContextWindow' => 128000, 'modality' => 'multimodal'],
            ['id' => 'gpt-4-turbo', 'displayName' => 'GPT-4 Turbo', 'maxContextWindow' => 128000, 'modality' => 'multimodal'],
        ];
    }

    private function getPricing(string $model): array
    {
        $prices = [
            'gpt-4o' => ['input' => 2.50, 'output' => 10.00],
            'gpt-4o-mini' => ['input' => 0.15, 'output' => 0.60],
            'gpt-4-turbo' => ['input' => 10.00, 'output' => 30.00],
            'gpt-3.5-turbo' => ['input' => 0.50, 'output' => 1.50],
        ];
        return $prices[$model] ?? ['input' => 0, 'output' => 0];
    }
}
