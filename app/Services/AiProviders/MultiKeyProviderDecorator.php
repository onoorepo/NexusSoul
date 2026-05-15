<?php

namespace App\Services\AiProviders;

use App\Contracts\AiProviderInterface;
use App\Models\AiApiKey;
use App\Models\AiError;
use App\Models\AiModelCapabilities;
use App\Models\AiResponse;
use App\Models\AiProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;

/**
 * Decorator that wraps an AiProviderInterface and provides
 * automatic key rotation when keys are exhausted or rate-limited.
 *
 * Keys are loaded from the ai_api_keys table and state changes
 * (cooldown_until, is_active) are persisted to the database.
 */
class MultiKeyProviderDecorator implements AiProviderInterface
{
    /** @var AiProviderInterface */
    protected $wrapped;

    /** @var string Provider slug */
    protected string $providerSlug;

    /** @var AiApiKey[] List of AiApiKey models */
    protected array $keyModels = [];

    /** @var array<int, array{model: AiApiKey, cooldownUntil: int|null, disabled: bool}> */
    protected array $keyStates = [];

    /** @var int Cooldown duration in seconds (default 1 hour) */
    protected int $cooldownSeconds = 3600;

    /** @var int Max retries per request */
    protected int $maxRetries = 3;

    /**
     * Constructor - accepts either a provider slug (to load keys from DB) or raw key strings.
     *
     * @param AiProviderInterface $wrapped
     * @param string|array $keys Either provider slug or array of raw key strings
     */
    public function __construct(AiProviderInterface $wrapped, $keys)
    {
        $this->wrapped = $wrapped;

        if (is_string($keys) && $keys !== '') {
            // Treat as provider slug - load keys from database
            $this->providerSlug = $keys;
            $this->loadKeysFromDb();
        } else {
            // Legacy: raw key strings (for backward compatibility)
            $this->providerSlug = $this->wrapped->getName();
            $this->initializeFromRawKeys($keys);
        }
    }

    /**
     * Load active AiApiKey models from the database for this provider.
     */
    protected function loadKeysFromDb(): void
    {
        $provider = AiProvider::where('slug', $this->providerSlug)->first();
        if (!$provider) {
            Log::warning("MultiKeyDecorator: Provider '{$this->providerSlug}' not found in ai_providers table.");
            return;
        }

        $this->keyModels = $provider->apiKeys()
            ->orderBy('slot')
            ->get()
            ->all();

        $this->initializeKeyStates();
    }

    /**
     * Initialize key states from loaded AiApiKey models.
     */
    protected function initializeKeyStates(): void
    {
        $this->keyStates = [];
        foreach ($this->keyModels as $index => $model) {
            $this->keyStates[$index] = [
                'model' => $model,
                'cooldownUntil' => $model->cooldown_until ? $model->cooldown_until->timestamp() : null,
                'disabled' => !$model->is_active,
            ];
        }
    }

    /**
     * Initialize from raw key strings (legacy mode - not persisted).
     */
    protected function initializeFromRawKeys(array $keys): void
    {
        $this->keyModels = [];
        $this->keyStates = [];
        foreach ($keys as $index => $key) {
            $this->keyStates[$index] = [
                'model' => null,
                'cooldownUntil' => null,
                'disabled' => false,
            ];
            // Store a fake model-like object for legacy mode
            $this->keyModels[$index] = (object)['api_key' => $key, 'id' => null];
        }
    }

    /**
     * Get the decrypted API key for the given state index.
     */
    protected function getDecryptedKey(int $index): ?string
    {
        if (!isset($this->keyModels[$index])) {
            return null;
        }

        $model = $this->keyModels[$index];
        if (!$model || !isset($model->api_key)) {
            return null;
        }

        // If it's an AiApiKey model, decrypt the stored key
        if ($model instanceof AiApiKey) {
            try {
                return Crypt::decryptString($model->api_key);
            } catch (\Exception $e) {
                Log::error("MultiKeyDecorator: Failed to decrypt key ID {$model->id}: " . $e->getMessage());
                return null;
            }
        }

        // Legacy: raw key string
        return $model->api_key;
    }

    /**
     * Get the next available key that is not in cooldown.
     * Returns [decryptedKey, stateIndex] or null if none available.
     */
    protected function getAvailableKey(): ?array
    {
        foreach ($this->keyStates as $index => &$state) {
            if ($state['disabled']) {
                continue;
            }
            if ($state['cooldownUntil'] && time() < $state['cooldownUntil']) {
                continue;
            }
            // Reset cooldown if expired
            if ($state['cooldownUntil'] && time() >= $state['cooldownUntil']) {
                $state['cooldownUntil'] = null;
                // Persist the cleared cooldown to DB
                $this->persistState($index);
            }
            $key = $this->getDecryptedKey($index);
            if ($key !== null) {
                return [$key, $index];
            }
        }
        return null;
    }

    /**
     * Mark a key as exhausted (temporary cooldown) or permanently disabled.
     * Changes are persisted to the database.
     */
    protected function markKeyFailure(int $index, AiError $error): void
    {
        if (!isset($this->keyStates[$index])) {
            return;
        }

        $state = &$this->keyStates[$index];
        $http = $error->httpCode;

        if ($http === 401) {
            // Permanent failure — key invalid
            $state['disabled'] = true;
            Log::warning("MultiKeyDecorator: Key index {$index} (ID: " . ($state['model']->id ?? 'N/A') . ") permanently disabled (401).");
        } elseif ($http === 429 || $http === 403) {
            // Rate limit or quota — temporary cooldown
            $state['cooldownUntil'] = time() + $this->cooldownSeconds;
            Log::warning("MultiKeyDecorator: Key index {$index} (ID: " . ($state['model']->id ?? 'N/A') . ") cooldown until " . date('c', $state['cooldownUntil']));
        } else {
            // Other errors — short cooldown (30s) to avoid hammering
            $state['cooldownUntil'] = time() + 30;
        }

        $this->persistState($index);
    }

    /**
     * Persist the state (cooldown_until, is_active) to the database.
     */
    protected function persistState(int $index): void
    {
        $state = $this->keyStates[$index];
        $model = $state['model'];

        if ($model instanceof AiApiKey) {
            $model->cooldown_until = $state['cooldownUntil'] ? now()->setTimestamp($state['cooldownUntil']) : null;
            $model->is_active = !$state['disabled'];
            $model->save();
        }
    }

    /**
     * Execute the request with automatic key rotation on HTTP 429/403/401.
     */
    protected function executeWithRotation(callable $call): AiResponse
    {
        $attempts = 0;
        $lastError = null;

        while ($attempts < $this->maxRetries) {
            $attempts++;
            $available = $this->getAvailableKey();
            if (!$available) {
                // No keys available
                return new AiResponse(
                    content: '',
                    model: 'unknown',
                    provider: $this->wrapped->getName(),
                    tokensIn: 0,
                    tokensOut: 0,
                    latencyMs: 0,
                    error: 'All API keys are exhausted or in cooldown.',
                    raw: []
                );
            }

            [$key, $index] = $available;

            // Inject key into provider for this call
            if (method_exists($this->wrapped, 'setApiKey')) {
                $this->wrapped->setApiKey($key);
            } else {
                Log::warning('MultiKeyDecorator: Provider does not support dynamic key injection. Using shared key state.');
            }

            $result = $call();

            // If successful, return immediately
            if ($result->isSuccess()) {
                $this->recordUsage($index, $result->tokensIn, $result->tokensOut);
                return $result;
            }

            // Record error and rotate
            $error = $result->error ? AiError::fromArray([
                'message' => $result->error,
                'http_code' => $result->httpCode ?? 0,
                'provider' => $this->wrapped->getName(),
            ]) : null;

            if ($error) {
                $this->markKeyFailure($index, $error);
                $lastError = $error;
            }

            // Exponential backoff before next attempt
            sleep(pow(2, $attempts - 1));
        }

        return new AiResponse(
            content: '',
            model: 'unknown',
            provider: $this->wrapped->getName(),
            tokensIn: 0,
            tokensOut: 0,
            latencyMs: 0,
            error: 'Max retries exceeded after key rotations. Last error: ' . ($lastError?->message ?? 'unknown'),
            raw: []
        );
    }

    /**
     * Record successful usage on the AiApiKey model.
     */
    protected function recordUsage(int $index, int $tokensIn, int $tokensOut): void
    {
        if (!isset($this->keyStates[$index])) {
            return;
        }

        $state = $this->keyStates[$index];
        $model = $state['model'];

        if ($model instanceof AiApiKey) {
            $model->recordUsage($tokensIn, $tokensOut);
        }
    }

    // ========== AiProviderInterface Delegation with rotation ==========

    public function getName(): string
    {
        return $this->wrapped->getName();
    }

    public function getSupportedModels(): array
    {
        return $this->wrapped->getSupportedModels();
    }

    public function generateContent(string $model, array $messages, array $options = []): AiResponse
    {
        return $this->executeWithRotation(fn() => $this->wrapped->generateContent($model, $messages, $options));
    }

    public function getEmbedding(string $model, string $text): array
    {
        $attempts = 0;
        while ($attempts < $this->maxRetries) {
            $attempts++;
            $available = $this->getAvailableKey();
            if (!$available) {
                return [];
            }

            [$key, $index] = $available;
            if (method_exists($this->wrapped, 'setApiKey')) {
                $this->wrapped->setApiKey($key);
            }

            try {
                $result = $this->wrapped->getEmbedding($model, $text);
                if (!empty($result)) {
                    $this->recordUsage($index, 0, 0);
                    return $result;
                }
                // Empty result likely indicates failure, mark key as problematic
                $this->markKeyFailure($index, AiError::fromArray([
                    'message' => 'Empty embedding result',
                    'http_code' => 0,
                    'provider' => $this->wrapped->getName(),
                ]));
            } catch (\Exception $e) {
                // Exception from the underlying provider (network error, etc.)
                $this->markKeyFailure($index, AiError::fromArray([
                    'message' => $e->getMessage(),
                    'http_code' => 0,
                    'provider' => $this->wrapped->getName(),
                ]));
            }

            sleep(pow(2, $attempts - 1));
        }
        return [];
    }

    public function listModels(): array
    {
        return $this->wrapped->listModels();
    }

    public function getCapabilities(string $model): ?AiModelCapabilities
    {
        return $this->wrapped->getCapabilities($model);
    }

    public function isAvailable(): bool
    {
        return $this->wrapped->isAvailable();
    }

    public function getHealthStatus(): string
    {
        $healthy = 0;
        $total = 0;
        foreach ($this->keyStates as $state) {
            $total++;
            if (!$state['disabled'] && !($state['cooldownUntil'] && time() < $state['cooldownUntil'])) {
                $healthy++;
            }
        }
        if ($total === 0) {
            return 'no_keys';
        }
        return $healthy > 0 ? 'healthy' : 'unhealthy';
    }

    /**
     * Get the provider slug this decorator is managing.
     */
    public function getProviderSlug(): string
    {
        return $this->providerSlug;
    }
}
