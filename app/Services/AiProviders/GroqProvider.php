<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('groq');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://api.groq.com/openai/v1/';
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
        // Groq supports embeddings for some models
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

         // Parse tool calls (Groq/OpenAI-compatible format)
         $toolCalls = [];
         foreach ($choice['message']['tool_calls'] ?? [] as $toolCall) {
             if (($toolCall['type'] ?? '') === 'function') {
                 $toolCalls[] = [
                     'name' => $toolCall['function']['name'] ?? '',
                     'arguments' => json_decode($toolCall['function']['arguments'] ?? '{}', true) ?? [],
                 ];
             }
         }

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
            ['id' => 'llama3-70b-8192', 'displayName' => 'Llama 3 70B', 'maxContextWindow' => 8192],
            ['id' => 'llama3-8b-8192', 'displayName' => 'Llama 3 8B', 'maxContextWindow' => 8192],
            ['id' => 'mixtral-8x7b-32768', 'displayName' => 'Mixtral 8x7B', 'maxContextWindow' => 32768],
        ];
    }

    private function getPricing(string $model): array
    {
        // Groq pricing per 1M tokens (approx)
        $prices = [
            'llama3-70b-8192' => ['input' => 0.59, 'output' => 0.79],
            'llama3-8b-8192' => ['input' => 0.05, 'output' => 0.08],
            'mixtral-8x7b-32768' => ['input' => 0.24, 'output' => 0.24],
        ];
        return $prices[$model] ?? ['input' => 0, 'output' => 0];
    }
}
