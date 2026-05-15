<?php

namespace App\Livewire\Traits;

use App\Models\AiApiKey;
use App\Models\AiProvider;
use App\Models\AiAuditLog;
use App\Services\AiHubOrchestratorService;
use App\Services\AiProviders\CircuitBreaker;
use App\Services\AiAuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait HasAiMonitoring
{
    public int $dailyTokenBurn = 0;
    public int $activeKeyCount = 0;
    public string $activeKeyStatus = 'unknown';
    public string $currentModel = 'gemini-2.5-flash';
    public string $currentProvider = 'google_gemini';
    public array $availableModels = [];
    public string $currentPersona = 'nexus_soul';
    public array $availablePersonas = [];
    public bool $isRotating = false;
    public int $totalKeys = 0;
    public int $cooldownKeys = 0;
    public int $activeProviders = 0;
    public int $activeKeySlot = 0;
    public array $circuitBreakerStates = [];
    public string $currentFallbackChain = 'fast';
    public array $availableFallbackChains = [];

    public function mountAiMonitoring(): void
    {
        $this->refreshAiData();
        $this->loadAvailableModels();
        $this->loadAvailablePersonas();
        $this->loadCircuitBreakerStates();
        $this->loadFallbackChains();
    }

    public function refreshAiData(): void
    {
        $this->dailyTokenBurn = $this->getDailyTokenBurn();
        $this->activeKeyCount = $this->getActiveKeyCount();
        $this->activeKeyStatus = $this->getActiveKeyStatus();
        $this->currentModel = $this->getCurrentModel();
        $this->currentProvider = $this->getCurrentProvider();
        $this->currentPersona = $this->getCurrentPersona();
        $this->totalKeys = $this->getTotalKeys();
        $this->cooldownKeys = $this->getCooldownKeys();
        $this->activeProviders = $this->getActiveProviders();
        $this->activeKeySlot = $this->getActiveKeySlot();
    }

    public function getDailyTokenBurn(): int
    {
        if (!AiAuditLog::tableExists()) {
            return 0;
        }

        return AiAuditLog::whereDate('created_at', now()->toDateString())
            ->sum(DB::raw('COALESCE(tokens_in, 0) + COALESCE(tokens_out, 0)'));
    }

    public function getActiveKeyCount(): int
    {
        if (!AiApiKey::tableExists()) {
            return 0;
        }

        return AiApiKey::where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('cooldown_until')
                    ->orWhere('cooldown_until', '<=', now());
            })
            ->count();
    }

    public function getTotalKeys(): int
    {
        if (!AiApiKey::tableExists()) {
            return 0;
        }

        return AiApiKey::count();
    }

    public function getCooldownKeys(): int
    {
        if (!AiApiKey::tableExists()) {
            return 0;
        }

        return AiApiKey::where('is_active', true)
            ->whereNotNull('cooldown_until')
            ->where('cooldown_until', '>', now())
            ->count();
    }

    public function getActiveProviders(): int
    {
        if (!AiProvider::tableExists()) {
            return 0;
        }

        return AiProvider::where('is_active', true)->count();
    }

    public function getActiveKeyStatus(): string
    {
        if (!AiApiKey::tableExists()) {
            return 'unavailable';
        }

        $activeKeyCount = $this->getActiveKeyCount();

        if ($activeKeyCount > 0) {
            return 'active';
        }

        $totalActive = AiApiKey::where('is_active', true)->count();
        if ($totalActive > 0) {
            return 'exhausted';
        }

        return 'none';
    }

    public function getCurrentModel(): string
    {
        return Cache::get('settings.ai_model', config('ai-hub.default_model', 'gemini-2.5-flash'));
    }

    public function getCurrentProvider(): string
    {
        return Cache::get('settings.ai_provider', config('ai-hub.default_provider', 'google_gemini'));
    }

    public function loadAvailableModels(): void
    {
        try {
            $this->availableModels = AiProvider::where('is_active', true)
                ->with('models')
                ->get()
                ->pluck('models')
                ->flatten()
                ->map(function ($model) {
                    return [
                        'id' => $model->model_id,
                        'name' => $model->display_name,
                        'displayName' => $model->display_name,
                        'provider' => $model->provider->name ?? 'unknown',
                        'provider_slug' => $model->provider->slug ?? 'unknown',
                        'provider_id' => $model->provider_id,
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            $this->availableModels = [];
        }
    }

    public function switchModel(string $model): void
    {
        Cache::forever('settings.ai_model', $model);
        $this->currentModel = $model;
        $this->loadAvailableModels();
    }

    public function getCurrentPersona(): string
    {
        return Cache::get('settings.ai_persona', 'nexus_soul');
    }

    public function loadAvailablePersonas(): void
    {
        $this->availablePersonas = config('services.ai.personas', [
            'nexus_soul' => 'Nexus Soul — Default professional AI',
            'souly' => 'Souly — Empathetic companion',
            'analyst' => 'Analyst — Data-focused, metric-driven',
            'gatekeeper' => 'Gatekeeper — Conservative, formal',
        ]);
    }

    public function switchPersona(string $personaKey): void
    {
        if (!array_key_exists($personaKey, $this->availablePersonas)) {
            throw new \InvalidArgumentException("Invalid persona: {$personaKey}");
        }
        Cache::forever('settings.ai_persona', $personaKey);
        $this->currentPersona = $personaKey;
    }

    public function forceKeyRotation(): void
    {
        $this->isRotating = true;

        try {
            $orchestrator = app(AiHubOrchestratorService::class);
            $breaker = app(CircuitBreaker::class);

            $allStates = $breaker->getAllStates();
            foreach (array_keys($allStates) as $key) {
                $breaker->reset($key);
            }

            Cache::forget('settings.ai_model');
            Cache::forget('settings.ai_provider');

            $this->refreshAiData();
            $this->loadCircuitBreakerStates();

            session()->flash('message', 'KEY_ROTATION: All circuit breakers reset and key pool refreshed.');
        } catch (\Exception $e) {
            session()->flash('error', 'KEY_ROTATION_FAILED: ' . $e->getMessage());
        } finally {
            $this->isRotating = false;
        }
    }

    public function refreshOnKeyRotation(): void
    {
        $this->refreshAiData();
    }

    public function getActiveKeySlot(): int
    {
        if (!AiApiKey::tableExists()) {
            return 0;
        }

        $activeKey = AiApiKey::where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('cooldown_until')
                    ->orWhere('cooldown_until', '<=', now());
            })
            ->orderBy('slot')
            ->first();

        return $activeKey ? (int) $activeKey->slot : 0;
    }

    public function loadCircuitBreakerStates(): void
    {
        try {
            $breaker = app(CircuitBreaker::class);
            $this->circuitBreakerStates = $breaker->getAllStates();
        } catch (\Exception $e) {
            $this->circuitBreakerStates = [];
        }
    }

    public function loadFallbackChains(): void
    {
        $this->availableFallbackChains = array_keys(config('ai-hub.fallback_chains', [
            'fast' => 'Fast',
            'quality' => 'Quality',
            'arabic' => 'Arabic',
            'budget' => 'Budget',
        ]));
        $this->currentFallbackChain = Cache::get('settings.fallback_chain', 'fast');
    }

    public function switchFallbackChain(string $chain): void
    {
        $validChains = array_keys(config('ai-hub.fallback_chains', []));
        if (!in_array($chain, $validChains)) {
            throw new \InvalidArgumentException("Invalid fallback chain: {$chain}");
        }
        Cache::forever('settings.fallback_chain', $chain);
        $this->currentFallbackChain = $chain;
        session()->flash('message', "FALLBACK_CHAIN: Switched to '{$chain}' chain.");
    }

    public function aiMonitoringListeners(): array
    {
        return [
            'refreshAiMonitoring' => 'refreshAiData',
            'refreshTokenBurn' => 'refreshAiData',
        ];
    }

    public function getKeyColorClass(string $status): string
    {
        return match($status) {
            'active' => 'bg-green-400',
            'exhausted' => 'bg-amber-400',
            'none' => 'bg-red-500',
            default => 'bg-gray-400',
        };
    }
}
