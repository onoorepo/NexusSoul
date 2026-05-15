<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Collection;
use App\Models\AiProvider;
use App\Models\AiApiKey;
use App\Models\AiModel;
use App\Services\SystemInstructionService;
use App\Services\AiModelSyncService;

class SystemSettings extends Component
{
    // Core settings
    public bool $aiEnabled;
    public string $globalSensitivity;
    public string $systemPrompt;
    public string $fallbackMode;
    public string $defaultProvider;
    public string $defaultModel;
    public string $adminPhone;
    public string $aiPersona;

    // API key management
    public array $providers = [];
    public array $selectedProviderKeys = []; // [provider_id => ['slot' => ['key' => '', 'active' => bool, 'label' => '']]]
    public Collection $availableProviders;

    // Available models per provider
    public array $providerModels = []; // [provider_id => array of models]

    // Available personas
    public array $availablePersonas = [];

    protected SystemInstructionService $instructionService;
    protected AiModelSyncService $syncService;

    public function mount()
    {
        $this->instructionService = app(SystemInstructionService::class);
        $this->syncService = app(AiModelSyncService::class);

        // Load core settings
        $this->aiEnabled = Cache::get('settings.ai_enabled', true);
        $this->globalSensitivity = Cache::get('settings.global_sensitivity', 'medium');
        $this->systemPrompt = $this->instructionService->getCurrent();
        $this->fallbackMode = Cache::get('settings.fallback_mode', 'manual');
        $this->defaultProvider = Cache::get('settings.default_provider', config('ai-hub.default_provider', 'google_gemini'));
        $this->defaultModel = Cache::get('settings.default_model', config('ai-hub.default_model', 'gemini-2.5-flash'));
        $this->adminPhone = Cache::get('settings.admin_phone', '01552341338');
        $this->aiPersona = Cache::get('settings.ai_persona', 'nexus_soul');

        // Load available personas
        $this->availablePersonas = config('services.ai.personas', [
            'nexus_soul' => 'Nexus Soul — Default professional AI',
            'souly' => 'Souly — Empathetic companion',
            'analyst' => 'Analyst — Data-focused, metric-driven',
            'gatekeeper' => 'Gatekeeper — Conservative, formal',
        ]);

        // Load all active providers
        $this->availableProviders = AiProvider::where('is_active', true)->orderBy('name')->get();
        
        // Initialize selected provider to first available or google_gemini
        $this->selectedProviderKeys = [];
        foreach ($this->availableProviders as $provider) {
            $this->loadProviderKeys($provider->id);
            $this->loadProviderModels($provider->id);
        }

        // If no providers loaded, try to get google_gemini
        $googleProvider = AiProvider::where('slug', 'google_gemini')->first();
        if ($googleProvider && empty($this->selectedProviderKeys)) {
            $this->selectedProviderKeys[$googleProvider->id] = [];
            $this->loadProviderKeys($googleProvider->id);
            $this->loadProviderModels($googleProvider->id);
        }
    }

    /**
     * Load API keys for a provider
     */
    protected function loadProviderKeys(int $providerId): void
    {
        $keys = AiApiKey::where('provider_id', $providerId)
            ->orderBy('slot')
            ->get()
            ->keyBy('slot');

        $this->selectedProviderKeys[$providerId] = [];
        for ($i = 1; $i <= 10; $i++) {
            $key = $keys->get($i);
            $this->selectedProviderKeys[$providerId][$i] = [
                'key' => $key ? decrypt($key->api_key) : '',
                'active' => $key ? (bool) $key->is_active : false,
                'label' => $key ? ($key->slot . ' - ' . substr($key->api_key, 0, 8) . '...') : "Slot {$i}",
            ];
        }
    }

    /**
     * Load available models for a provider from database
     */
    protected function loadProviderModels(int $providerId): void
    {
        $provider = AiProvider::find($providerId);
        if (!$provider) {
            $this->providerModels[$providerId] = [];
            return;
        }

        $models = $provider->models()
            ->where('is_active', true)
            ->orderBy('display_name')
            ->get();

        $this->providerModels[$providerId] = $models->map(function ($model) {
            return [
                'id' => $model->model_id,
                'name' => $model->display_name ?? $model->model_id,
                'context' => $model->max_context_length ?? 0,
                'capabilities' => $model->capabilities ?? [],
            ];
        })->toArray();
    }

    /**
     * Refresh model list from provider APIs
     */
    public function refreshModels(int $providerId)
    {
        try {
            $provider = AiProvider::find($providerId);
            if (!$provider) {
                session()->flash('error', 'Provider not found.');
                return;
            }

            $count = $this->syncService->syncProviderModels($provider->slug);
            $this->loadProviderModels($providerId);
            session()->flash('message', "MODEL_SYNC: Refreshed {$count} models from {$provider->name}.");
        } catch (\Exception $e) {
            Log::error("SystemSettings: Failed to sync models for provider {$providerId}: " . $e->getMessage());
            session()->flash('error', 'Failed to sync models: ' . $e->getMessage());
        }
    }

    /**
     * Save all settings
     */
    public function saveSettings()
    {
        // Save core settings to cache
        Cache::forever('settings.ai_enabled', $this->aiEnabled);
        Cache::forever('settings.global_sensitivity', $this->globalSensitivity);
        $this->instructionService->setCurrent($this->systemPrompt);
        Cache::forever('settings.fallback_mode', $this->fallbackMode);
        Cache::forever('settings.default_provider', $this->defaultProvider);
        Cache::forever('settings.default_model', $this->defaultModel);
        Cache::forever('settings.admin_phone', $this->adminPhone);
        Cache::forever('settings.ai_persona', $this->aiPersona);

        // Persist API keys for all providers
        foreach ($this->selectedProviderKeys as $providerId => $slots) {
            $provider = AiProvider::find($providerId);
            if (!$provider) {
                continue;
            }

            // Get existing keys for this provider
            $existingKeys = AiApiKey::where('provider_id', $providerId)
                ->orderBy('slot')
                ->get()
                ->keyBy('slot');

            for ($i = 1; $i <= 10; $i++) {
                if (!isset($slots[$i])) {
                    continue;
                }

                $slotData = $slots[$i];
                $keyValue = trim($slotData['key'] ?? '');

                if (empty($keyValue)) {
                    // Delete empty keys
                    if (isset($existingKeys[$i])) {
                        $existingKeys[$i]->delete();
                    }
                    continue;
                }

                // Encrypt the key
                $encryptedKey = encrypt($keyValue);

                // Update or create
                $keyRecord = $existingKeys[$i] ?? new AiApiKey([
                    'provider_id' => $providerId,
                    'slot' => $i,
                ]);
                
                $keyRecord->api_key = $encryptedKey;
                $keyRecord->is_active = (bool) ($slotData['active'] ?? false);
                $keyRecord->cooldown_until = null; // Reset cooldown on key change
                $keyRecord->usage_count = $keyRecord->id ? $keyRecord->usage_count : 0;
                $keyRecord->save();
            }
        }

        // Update ai-hub config with defaults
        config(['ai-hub.default_provider' => $this->defaultProvider]);
        config(['ai-hub.default_model' => $this->defaultModel]);

        session()->flash('message', 'SYSTEM_UPDATE: AI Hub configurations saved successfully.');
    }

    /**
     * Reset cooldown for a specific key
     */
    public function resetKeyCooldown(int $providerId, int $slot)
    {
        $key = AiApiKey::where('provider_id', $providerId)
            ->where('slot', $slot)
            ->first();

        if ($key) {
            $key->update([
                'cooldown_until' => null,
                'is_active' => true,
            ]);
            session()->flash('message', "KEY_RESET: Cooldown cleared for {$key->provider->name} slot {$slot}.");
        } else {
            session()->flash('error', 'Key not found.');
        }
    }

    public function render()
    {
        // Prepare data for view
        $providersData = [];
        foreach ($this->availableProviders as $provider) {
            $providersData[] = [
                'id' => $provider->id,
                'name' => $provider->name,
                'slug' => $provider->slug,
                'keys' => $this->selectedProviderKeys[$provider->id] ?? [],
                'models' => $this->providerModels[$provider->id] ?? [],
            ];
        }

        return view('livewire.system-settings', [
            'providers' => $providersData,
            'availablePersonas' => $this->availablePersonas,
            'currentPersona' => $this->aiPersona,
            'defaultProvider' => $this->defaultProvider,
            'defaultModel' => $this->defaultModel,
        ]);
    }
}
