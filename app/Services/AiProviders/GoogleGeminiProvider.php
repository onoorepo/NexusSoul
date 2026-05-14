<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use App\Models\AiModelCapabilities;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleGeminiProvider extends BaseAiProvider
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        parent::__construct('google_gemini');
        $this->apiKey = $apiKey;
    }

    public function setApiKey(string $key): void
    {
        $this->apiKey = $key;
    }

    protected function getBaseUrl(): string
    {
        return 'https://generativelanguage.googleapis.com/v1beta/';
    }

    protected function getAuthHeaders(): array
    {
        return []; // key passed as query param
    }

    protected function getGenerateEndpoint(string $model): string
    {
        return "models/{$model}:generateContent?key={$this->apiKey}";
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        return "models/{$model}:embedContent?key={$this->apiKey}";
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        $contents = [];
        foreach ($messages as $msg) {
            $role = $msg['role'];
            // Map roles: assistant -> model, function -> user
            $geminiRole = $role === 'assistant' ? 'model' : (($role === 'function') ? 'user' : $role);
            $parts = [];

            if ($role === 'function') {
                // Function response
                $parts[] = [
                    'functionResponse' => [
                        'name' => $msg['name'],
                        'response' => ['content' => $msg['content']],
                    ],
                ];
            } elseif (isset($msg['function_call'])) {
                // Assistant wants to call a function
                $call = $msg['function_call'];
                $args = is_string($call['arguments'] ?? null) ? json_decode($call['arguments'], true) : ($call['arguments'] ?? []);
                $parts[] = [
                    'functionCall' => [
                        'name' => $call['name'],
                        'args' => $args,
                    ],
                ];
                // Optionally also include text if any
                if (!empty($msg['content'])) {
                    $parts[] = ['text' => $msg['content']];
                }
            } else {
                // Regular text message
                $parts[] = ['text' => $msg['content']];
            }

            $contents[] = ['role' => $geminiRole, 'parts' => $parts];
        }

        $payload = ['contents' => $contents];

        // Generation config
        if (isset($options['temperature']) || isset($options['max_tokens'])) {
            $payload['generationConfig'] = [];
            if (isset($options['temperature'])) $payload['generationConfig']['temperature'] = $options['temperature'];
            if (isset($options['max_tokens'])) $payload['generationConfig']['maxOutputTokens'] = $options['max_tokens'];
        }

        // Tools
        if (isset($options['tools'])) {
            $payload['tools'] = $options['tools'];
        }
        if (isset($options['tool_choice'])) {
            $payload['toolConfig'] = ['functionCallingConfig' => ['mode' => $options['tool_choice']]];
        }

        return $payload;
    }

    protected function buildEmbeddingPayload(string $model, string $text): array
    {
        return [
            'model' => "models/{$model}",
            'content' => ['parts' => [['text' => $text]]],
        ];
    }

    protected function parseResponse(array $response, string $model): AiResponse
    {
        $candidate = $response['candidates'][0] ?? [];
        $content = '';
        $toolCalls = [];

        foreach ($candidate['content']['parts'] ?? [] as $part) {
            if (isset($part['text'])) {
                $content .= $part['text'];
            }
            if (isset($part['functionCall'])) {
                $toolCalls[] = [
                    'name' => $part['functionCall']['name'],
                    'arguments' => $part['functionCall']['args'] ?? [],
                ];
            }
        }

        $tokensIn = $response['usageMetadata']['promptTokenCount'] ?? 0;
        $tokensOut = $response['usageMetadata']['candidatesTokenCount'] ?? 0;
        $finishReason = $candidate['finishReason'] ?? null;
        $safetyRatings = $candidate['safetyRatings'] ?? [];

        // Pricing per 1M tokens (in cents)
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
            finishReason: $finishReason,
            safetyRatings: $safetyRatings,
            toolCalls: $toolCalls
        );
    }

    protected function parseEmbeddingResponse(array $response): array
    {
        return $response['embedding']['values'] ?? [];
    }

    protected function parseModelsResponse(array $response): array
    {
        return collect($response['models'] ?? [])
            ->filter(fn($m) => str_contains($m['name'] ?? '', 'models/'))
            ->map(fn($m) => [
                'id' => str_replace('models/', '', $m['name']),
                'displayName' => $m['displayName'] ?? $m['name'],
                'maxContextWindow' => $m['inputTokenLimit'] ?? null,
                'modality' => 'multimodal',
                'pricing' => isset($m['inputPrice']) ? ['input' => (float)$m['inputPrice'], 'output' => (float)($m['outputPrice'] ?? 0)] : null,
            ])
            ->values()
            ->toArray();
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
            ['id' => 'gemini-2.5-flash', 'displayName' => 'Gemini 2.5 Flash', 'maxContextWindow' => 1048576, 'modality' => 'multimodal', 'pricing' => ['input' => 0.35, 'output' => 1.05]],
            ['id' => 'gemini-2.5-pro', 'displayName' => 'Gemini 2.5 Pro', 'maxContextWindow' => 2097152, 'modality' => 'multimodal', 'pricing' => ['input' => 1.25, 'output' => 5.00]],
        ];
    }

    private function getPricing(string $model): array
    {
        $defaults = [
            'gemini-2.5-flash' => ['input' => 0.35, 'output' => 1.05],
            'gemini-2.5-pro' => ['input' => 1.25, 'output' => 5.00],
            'gemini-2.5-flash-lite' => ['input' => 0.10, 'output' => 0.40],
            'gemini-1.5-flash' => ['input' => 0.075, 'output' => 0.30],
            'gemini-1.5-pro' => ['input' => 1.25, 'output' => 5.00],
        ];
        return $defaults[$model] ?? ['input' => 0, 'output' => 0];
    }
}
