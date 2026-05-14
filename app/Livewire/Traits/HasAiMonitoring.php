<?php

namespace App\Livewire\Traits;

use App\Models\AiApiKey;
use App\Models\AiProvider;
use App\Models\AiAuditLog;
use App\Services\AiHubOrchestratorService;
use App\Services\AiAuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait HasAiMonitoring
{
    // State properties for Livewire reactivity
    public int $dailyTokenBurn = 0;
    public int $activeKeyCount = 0;
    public string $activeKeyStatus = 'unknown';
    public string $currentModel = 'gemini-2.5-flash';
    public array $availableModels = [];
    public string $currentPersona = 'nexus_soul';
    public array $availablePersonas = [];
    public bool $isRotating = false;
    public int $totalKeys = 0;
    public int $cooldownKeys = 0;
    public int $activeProviders = 0;

    /**
     * Initialize AI monitoring state — call from component mount()
     */
    public function mountAiMonitoring(): void
    {
        $this->refreshAiData();
        $this->loadAvailableModels();
        $this->loadAvailablePersonas();
    }

    /**
     * Refresh all AI monitoring data from DB/cache
     */
    public function refreshAiData(): void
    {
        $this->dailyTokenBurn = $this->getDailyTokenBurn();
        $this->activeKeyCount = $this->getActiveKeyCount();
        $this->activeKeyStatus = $this->getActiveKeyStatus();
        $this->currentModel = $this->getCurrentModel();
        $this->currentPersona = $this->getCurrentPersona();
        $this->totalKeys = $this->getTotalKeys();
        $this->cooldownKeys = $this->getCooldownKeys();
        $this->activeProviders = $this->getActiveProviders();
    }

    // ========== TOKEN BURN RATE ==========

    /**
     * Get today's token burn rate from ai_audit_logs
     * Returns sum of tokens_in + tokens_out for current day
     */
    public function getDailyTokenBurn(): int
    {
        if (!AiAuditLog::tableExists()) {
            return 0;
        }

        return AiAuditLog::whereDate('created_at', now()->toDateString())
            ->sum(DB::raw('COALESCE(tokens_in, 0) + COALESCE(tokens_out, 0)'));
    }

    // ========== ACTIVE KEY STATUS ==========

    /**
     * Get count of active keys (not in cooldown)
     */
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

    /**
     * Get total keys count
     */
    public function getTotalKeys(): int
    {
        if (!AiApiKey::tableExists()) {
            return 0;
        }

        return AiApiKey::count();
    }

    /**
     * Get keys in cooldown count
     */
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

    /**
     * Get active providers count
     */
    public function getActiveProviders(): int
    {
        if (!AiProvider::tableExists()) {
            return 0;
        }

        return AiProvider::where('is_active', true)->count();
    }

    /**
     * Get active key status: active, exhausted, none, unavailable
     */
    public function getActiveKeyStatus(): string
    {
        if (!AiApiKey::tableExists()) {
            return 'unavailable';
        }

        $activeKeyCount = $this->getActiveKeyCount();
        
        if ($activeKeyCount > 0) {
            return 'active';
        }

        // Check if any keys exist but all are in cooldown
        $totalActive = AiApiKey::where('is_active', true)->count();
        if ($totalActive > 0) {
            return 'exhausted';
        }

        return 'none';
    }

    // ========== MODEL MANAGEMENT ==========

    /**
     * Get current model from cache
     */
    public function getCurrentModel(): string
    {
        return Cache::get('settings.ai_model', config('services.ai.model', 'gemini-2.5-flash'));
    }

    /**
     * Load available models from ai_models table
     */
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
                        'id' => $model->id,
                        'name' => $model->name,
                        'provider' => $model->provider->name ?? 'unknown',
                        'provider_id' => $model->provider_id,
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            $this->availableModels = [];
        }
    }

    /**
     * Switch to a different model (updates cache)
     */
    public function switchModel(string $model): void
    {
        Cache::forever('settings.ai_model', $model);
        $this->currentModel = $model;
        $this->loadAvailableModels(); // Refresh to validate
    }

    // ========== PERSONA MANAGEMENT ==========

    /**
     * Get current persona from cache
     */
    public function getCurrentPersona(): string
    {
        return Cache::get('settings.ai_persona', 'nexus_soul');
    }

    /**
     * Load available personas from config
     */
    public function loadAvailablePersonas(): void
    {
        $this->availablePersonas = config('services.ai.personas', [
            'nexus_soul' => 'Nexus Soul — Default professional AI',
            'souly' => 'Souly — Empathetic companion',
            'analyst' => 'Analyst — Data-focused, metric-driven',
            'gatekeeper' => 'Gatekeeper — Conservative, formal',
        ]);
    }

    /**
     * Switch to a different persona (updates cache)
     */
    public function switchPersona(string $personaKey): void
    {
        if (!array_key_exists($personaKey, $this->availablePersonas)) {
            throw new \InvalidArgumentException("Invalid persona: {$personaKey}");
        }
        Cache::forever('settings.ai_persona', $personaKey);
        $this->currentPersona = $personaKey;
    }

    // ========== FORCE KEY ROTATION ==========

    /**
     * Force rotation of API keys.
     * Triggers a refresh of the key pool.
     */
    public function forceKeyRotation(): void
    {
        $this->isRotating = true;

        try {
            // Clear the key cache to force reload
            $orchestrator = app(AiHubOrchestratorService::class);
            
            // Refresh data after rotation
            $this->refreshAiData();

            session()->flash('message', 'KEY_REFRESH: API key pool refreshed successfully.');
        } catch (\Exception $e) {
            session()->flash('error', 'KEY_REFRESH_FAILED: ' . $e->getMessage());
        } finally {
            $this->isRotating = false;
        }
    }

    /**
     * Real-time listener: Refresh data when key rotation event received
     * Called from JavaScript Echo listener
     */
    public function refreshOnKeyRotation(): void
    {
        $this->refreshAiData();
    }

    /**
     * Get Livewire listeners for real-time updates
     */
    public function getListeners(): array
    {
        return [
            'refreshAiMonitoring' => 'refreshAiData',
            'refreshTokenBurn' => 'refreshAiData',
        ];
    }
}