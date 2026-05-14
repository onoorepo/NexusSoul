<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\AiResponse;
use App\Services\AiProviders\CircuitBreaker;
use App\Services\AiProviders\MultiKeyProviderDecorator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * AiHubOrchestratorService — central routing and fallback for AI requests.
 *
 * Responsibilities:
 * - Resolve provider/model chain (explicit or named fallback)
 * - Check cache before execution
 * - Execute with circuit breaker protection
 * - Log audit trails
 * - Cache successful responses
 */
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

    /**
     * Main entry point. Execute AI request with fallback chain.
     *
     * @param array $messages Array of ['role' => 'user'|'assistant'|'system', 'content' => string]
     * @param string|null $providerSlug Explicit provider slug
     * @param string|null $model Explicit model ID
     * @param string|null $chainName Named fallback chain from config
     * @param array $options Additional options (temperature, max_tokens, etc.)
     * @param string $sessionId Optional session ID for audit; auto-generated if null
     * @return AiResponse
     */
    public function execute(
        array $messages,
        ?string $providerSlug = null,
        ?string $model = null,
        ?string $chainName = null,
        array $options = [],
        ?string $sessionId = null
    ): AiResponse {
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
                // Cache check
                $cacheKey = $this->cache->makeKey($prompt, $modelId, $providerSlug, $options);
                $cached = $this->cache->get($cacheKey);
                if ($cached) {
                    $this->audit->logResponse($sessionId, $cached, $cached['tokensIn'], $cached['tokensOut'], $cached['latencyMs'], $cached['costMicroCents'] / 1_000_000, true);
                    Log::info("AiHub: Cache hit for {$providerSlug}/{$modelId}");
                    return $this->arrayToAiResponse($cached);
                }

                // Circuit breaker
                $breakerKey = "{$providerSlug}:{$modelId}";
                if (!$this->breaker->allow($breakerKey)) {
                    Log::info("CircuitBreaker: skipping {$breakerKey}");
                    continue;
                }

                // Build provider instance with multi-key handling
                $provider = $this->buildProvider($providerSlug);

                // Log request
                $this->audit->logRequest($sessionId, $providerSlug, $modelId, $this->sanitizeRequest($messages, $options));

                $start = microtime(true);
                try {
                    $result = $provider->generateContent($modelId, $messages, $options);
                    $latency = (int)((microtime(true) - $start) * 1000);

                    if ($result->isSuccess()) {
                        $this->breaker->recordSuccess($breakerKey);
                        // Cache success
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

                    // Failed — record error and move on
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

        // If we reach here, all providers/models failed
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

    /**
     * Execute the same prompt across multiple models for comparison.
     *
     * @return array<string, AiResponse> provider_model => response
     */
    public function executeMultiModel(string $prompt, array $targets, array $options = []): array
    {
        $results = [];
        foreach ($targets as $target) {
            // target format: 'provider:model'
            [$provider, $model] = explode(':', $target, 2);
            $sessionId = $this->generateSessionId();
            $messages = [['role' => 'user', 'content' => $prompt]];
            $results[$target] = $this->execute($messages, $provider, $model, null, $options, $sessionId);
        }
        return $results;
    }

    // ========== Helpers ==========

    protected function resolveChain(?string $provider, ?string $model, ?string $chainName): array
    {
        // If explicit provider + model, single-step chain
        if ($provider && $model) {
            return [['provider' => $provider, 'models' => [$model]]];
        }

        // If provider only, try its default models list
        if ($provider && !$model) {
            $defaults = $this->getDefaultModelsForProvider($provider);
            return [['provider' => $provider, 'models' => $defaults]];
        }

        // If chainName provided
        if ($chainName) {
            $chains = config('ai-hub.fallback_chains', []);
            if (isset($chains[$chainName])) {
                return $chains[$chainName];
            }
        }

        // Default chain from config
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
        // Instantiate with empty key to get defaults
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
            // fall through to exception
        }
        throw new \App\Exceptions\NoModelsAvailableException($slug);
    }

    protected function buildProvider(string $slug): AiProviderInterface
    {
        $class = $this->providerConfigs[$slug] ?? null;
        if (!$class || !class_exists($class)) {
            throw new \InvalidArgumentException("Provider class not found for '{$slug}'");
        }

        // For multi-key providers, load keys from database via decorator
        $multiKeyProviders = config('ai-hub.multi_key_providers', []);
        $isMultiKey = isset($multiKeyProviders[$slug]) || in_array($slug, ['google_gemini', 'openai', 'anthropic', 'groq']);

        $provider = null;

        if ($isMultiKey) {
            // Pass provider slug to decorator; it will load keys from DB
            $baseProvider = new $class('');
            $provider = new MultiKeyProviderDecorator($baseProvider, $slug);
        } else {
            // Single-key providers: load from config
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
        // Strip any sensitive data if needed
        return [
            'messages' => $messages,
            'options' => $options,
        ];
    }

    protected function generateSessionId(): string
    {
        return Str::uuid()->toString();
    }

    // ====== Global settings ======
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

    /**
     * Get embedding vector for text using configured provider or specified.
     */
    public function getEmbedding(string $text, ?string $provider = null, ?string $model = null, array $options = []): array
    {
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

