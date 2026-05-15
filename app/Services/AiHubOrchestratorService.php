<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use App\Services\AiProviders\CircuitBreaker;
use App\Services\AiProviders\MultiKeyProviderDecorator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiHubOrchestratorService
{
    protected AiCacheManager $cache;
    protected AiAuditLogger $audit;
    protected CircuitBreaker $breaker;
    protected array $providerConfigs;

    public function __construct(AiCacheManager $cache, AiAuditLogger $audit, CircuitBreaker $breaker)
    {
        $this->cache = $cache;
        $this->audit = $audit;
        $this->breaker = $breaker;
        $this->providerConfigs = config('ai-hub.providers', []);
    }

    public function execute(
        array $messages,
        ?string $providerSlug = null,
        ?string $model = null,
        ?string $chainName = null,
        array $options = [],
        ?string $sessionId = null
    ): AiResponse {
        if ($this->isKillSwitchActive()) {
            return new AiResponse(
                content: '',
                model: $model ?? 'unknown',
                provider: $providerSlug ?? 'none',
                tokensIn: 0,
                tokensOut: 0,
                latencyMs: 0,
                error: 'AI Kill-Switch is active. All AI operations are halted.',
                raw: []
            );
        }

        $chainName = $chainName ?? Cache::get('settings.fallback_chain', null);
        $chain = $this->resolveChain($providerSlug, $model, $chainName);
        if (empty($chain)) {
            throw new \InvalidArgumentException('No AI provider chain could be resolved.');
        }

        $prompt = $this->messagesToPrompt($messages);
        $sessionId = $sessionId ?: $this->generateSessionId();

        foreach ($chain as $step) {
            $providerSlug = $step['provider'];
            $modelsToTry = $step['models'] ?? $this->getDefaultModelsForProvider($providerSlug);
            if (empty($modelsToTry)) {
                continue;
            }

            foreach ($modelsToTry as $modelId) {
                $cacheKey = $this->cache->makeKey($prompt, $modelId, $providerSlug, $options);
                $cached = $this->cache->get($cacheKey);
                if ($cached) {
                    $this->audit->logResponse($sessionId, $cached, $cached['tokensIn'], $cached['tokensOut'], $cached['latencyMs'], $cached['costMicroCents'] / 1_000_000, true);
                    Log::info("AiHub: Cache hit for {$providerSlug}/{$modelId}");
                    return $this->arrayToAiResponse($cached);
                }

                $breakerKey = "{$providerSlug}:{$modelId}";
                if (!$this->breaker->allow($breakerKey)) {
                    Log::info("CircuitBreaker: skipping {$breakerKey}");
                    continue;
                }

                $provider = $this->buildProvider($providerSlug);

                $this->audit->logRequest($sessionId, $providerSlug, $modelId, $this->sanitizeRequest($messages, $options));

                if ($this->isThrottleActive()) {
                    usleep(500000);
                }

                $start = microtime(true);
                try {
                    $result = $provider->generateContent($modelId, $messages, $options);
                    $latency = (int)((microtime(true) - $start) * 1000);

                    if ($result->isSuccess()) {
                        $this->breaker->recordSuccess($breakerKey);
                        $cacheData = [
                            'content' => $result->content,
                            'model' => $result->model,
                            'provider' => $result->provider,
                            'tokensIn' => $result->tokensIn,
                            'tokensOut' => $result->tokensOut,
                            'latencyMs' => $latency,
                            'error' => null,
                            'costMicroCents' => $result->costMicroCents,
                            'raw' => $result->raw,
                            'finishReason' => $result->finishReason,
                            'safetyRatings' => $result->safetyRatings,
                        ];
                        $this->cache->put($cacheKey, $cacheData);
                        $this->audit->logResponse($sessionId, $cacheData, $result->tokensIn, $result->tokensOut, $latency, $result->costMicroCents / 1_000_000, false);
                        return $result;
                    }

                    $this->breaker->recordFailure($breakerKey);
                    $this->audit->logFailure($sessionId, $result->error ?? 'Unknown error', 'provider_error');
                    Log::warning("AiHub: Provider {$providerSlug} model {$modelId} failed: " . ($result->error ?? 'unknown'));
                } catch (\Exception $e) {
                    $this->breaker->recordFailure($breakerKey);
                    $this->audit->logFailure($sessionId, $e->getMessage(), 'exception');
                    Log::error("AiHub: Exception from {$providerSlug}/{$modelId}: " . $e->getMessage());
                }
            }
        }

        $lastError = 'All AI providers in chain failed.';
        return new AiResponse(
            content: '',
            model: $model ?? 'unknown',
            provider: $providerSlug ?? 'none',
            tokensIn: 0,
            tokensOut: 0,
            latencyMs: 0,
            error: $lastError,
            raw: []
        );
    }

    public function executeMultiModel(string $prompt, array $targets, array $options = []): array
    {
        $results = [];
        foreach ($targets as $target) {
            [$provider, $model] = explode(':', $target, 2);
            $sessionId = $this->generateSessionId();
            $messages = [['role' => 'user', 'content' => $prompt]];
            $results[$target] = $this->execute($messages, $provider, $model, null, $options, $sessionId);
        }
        return $results;
    }

    public function isKillSwitchActive(): bool
    {
        return (bool) Cache::get('settings.ai_kill_switch', false);
    }

    public function isThrottleActive(): bool
    {
        return (bool) Cache::get('settings.emergency_throttle', false);
    }

    protected function resolveChain(?string $provider, ?string $model, ?string $chainName): array
    {
        if ($provider && $model) {
            return [['provider' => $provider, 'models' => [$model]]];
        }

        if ($provider && !$model) {
            $defaults = $this->getDefaultModelsForProvider($provider);
            return [['provider' => $provider, 'models' => $defaults]];
        }

        if ($chainName) {
            $chains = config('ai-hub.fallback_chains', []);
            if (isset($chains[$chainName])) {
                return $chains[$chainName];
            }
        }

        $defaultProvider = config('ai-hub.default_provider', 'google_gemini');
        $defaultModel = config('ai-hub.default_model', 'gemini-2.5-flash');
        return [['provider' => $defaultProvider, 'models' => [$defaultModel]]];
    }

    protected function getDefaultModelsForProvider(string $slug): array
    {
        if (!isset($this->providerConfigs[$slug])) {
            throw new \InvalidArgumentException("Provider '{$slug}' not configured.");
        }
        $class = $this->providerConfigs[$slug];
        try {
            $ref = new \ReflectionClass($class);
            $instance = $ref->newInstanceWithoutConstructor();
            if (method_exists($instance, 'getDefaultModels')) {
                $models = $instance->getDefaultModels();
                if (empty($models)) {
                    throw new \App\Exceptions\NoModelsAvailableException($slug);
                }
                return $models;
            }
        } catch (\ReflectionException $e) {
        }
        throw new \App\Exceptions\NoModelsAvailableException($slug);
    }

    protected function buildProvider(string $slug): AiProviderInterface
    {
        $class = $this->providerConfigs[$slug] ?? null;
        if (!$class || !class_exists($class)) {
            throw new \InvalidArgumentException("Provider class not found for '{$slug}'");
        }

        $multiKeyProviders = config('ai-hub.multi_key_providers', []);
        $isMultiKey = isset($multiKeyProviders[$slug]) || in_array($slug, ['google_gemini', 'openai', 'anthropic', 'groq']);

        $provider = null;

        if ($isMultiKey) {
            $baseProvider = new $class('');
            $provider = new MultiKeyProviderDecorator($baseProvider, $slug);
        } else {
            $keyConfig = config("ai-hub.api_keys.{$slug}", '');
            if (is_array($keyConfig)) {
                if ($slug === 'cloudflare') {
                    $provider = new $class($keyConfig['account_id'] ?? '', $keyConfig['api_key'] ?? '');
                } else {
                    $provider = new $class($keyConfig['api_key'] ?? '');
                }
            } else {
                $keys = array_filter(array_map('trim', explode(',', (string)$keyConfig)));
                $singleKey = $keys[0] ?? '';
                $provider = new $class($singleKey);
            }
        }

        if (!($provider instanceof AiProviderInterface)) {
            throw new \RuntimeException("Provider '{$slug}' does not implement AiProviderInterface");
        }

        return $provider;
    }

    protected function messagesToPrompt(array $messages): string
    {
        $text = '';
        foreach ($messages as $m) {
            $role = $m['role'];
            $content = $m['content'];
            $text .= "{$role}: {$content}\n";
        }
        return trim($text);
    }

    protected function arrayToAiResponse(array $data): AiResponse
    {
        return new AiResponse(
            content: $data['content'],
            model: $data['model'],
            provider: $data['provider'],
            tokensIn: $data['tokensIn'],
            tokensOut: $data['tokensOut'],
            latencyMs: $data['latencyMs'],
            error: $data['error'],
            costMicroCents: $data['costMicroCents'],
            raw: $data['raw'],
            finishReason: $data['finishReason'] ?? null,
            safetyRatings: $data['safetyRatings'] ?? []
        );
    }

    protected function sanitizeRequest(array $messages, array $options): array
    {
        return [
            'messages' => $messages,
            'options' => $options,
        ];
    }

    protected function generateSessionId(): string
    {
        return Str::uuid()->toString();
    }

    public function setGlobalDefault(string $provider, string $model): void
    {
        config(['ai-hub.default_provider' => $provider, 'ai-hub.default_model' => $model]);
    }

    public function getGlobalDefault(): array
    {
        return [
            'provider' => config('ai-hub.default_provider'),
            'model' => config('ai-hub.default_model'),
        ];
    }

    public function getEmbedding(string $text, ?string $provider = null, ?string $model = null, array $options = []): array
    {
        if ($this->isKillSwitchActive()) {
            return [];
        }

        $provider = $provider ?: config('ai-hub.default_provider', 'google_gemini');
        $model = $model ?: $this->getDefaultEmbeddingModelForProvider($provider);
        $providerInstance = $this->buildProvider($provider);
        return $providerInstance->getEmbedding($model, $text);
    }

    protected function getDefaultEmbeddingModelForProvider(string $slug): string
    {
        $map = config('ai-hub.embedding_models', [
            'google_gemini' => 'text-embedding-004',
            'openai' => 'text-embedding-3-small',
            'mistral' => 'mistral-embed',
            'cohere' => 'embed-english-v3.0',
        ]);
        return $map[$slug] ?? '';
    }
}
