<?php

namespace App\Services;

use App\Models\AiProvider;
use App\Models\AiModel;
use Illuminate\Support\Facades\Log;
use App\Contracts\AiProviderInterface;

/**
 * AiModelSyncService: Fetches model lists from providers and syncs to database.
 *
 * Used to dynamically populate ai_providers and ai_models tables.
 */
class AiModelSyncService
{
    protected array $providerConfigs;

    public function __construct()
    {
        $this->providerConfigs = config('ai-hub.providers', []);
    }

    /**
     * Sync models for a single provider slug.
     *
     * @return int Number of models synced
     */
    public function syncProviderModels(string $providerSlug): int
    {
        if (!isset($this->providerConfigs[$providerSlug])) {
            throw new \InvalidArgumentException("Provider '{$providerSlug}' not configured.");
        }

        $providerClass = $this->providerConfigs[$providerSlug];
        $key = $this->resolveApiKey($providerSlug);
        if (!$key) {
            Log::warning("AiModelSync: No API key configured for provider '{$providerSlug}'. Skipping.");
            return 0;
        }

        // Instantiate provider
        $provider = new $providerClass($key);
        if (!($provider instanceof AiProviderInterface)) {
            throw new \RuntimeException("Provider class must implement AiProviderInterface");
        }

        // Ensure provider record exists
        $providerRecord = AiProvider::firstOrCreate(
            ['slug' => $providerSlug],
            ['name' => $provider->getName(), 'is_active' => true]
        );

        $remoteModels = $provider->listModels();
        $synced = 0;

        foreach ($remoteModels as $m) {
            AiModel::updateOrCreate(
                [
                    'provider_id' => $providerRecord->id,
                    'model_id' => $m['id'],
                ],
                [
                    'display_name' => $m['displayName'] ?? $m['id'],
                    'max_context_window' => $m['maxContextWindow'] ?? null,
                    'modality' => $m['modality'] ?? null,
                    'pricing' => $m['pricing'] ?? null,
                    'is_active' => true,
                ]
            );
            $synced++;
        }

        // Mark any previously existing models for this provider that are no longer in remote list as inactive
        $remoteIds = collect($remoteModels)->pluck('id')->toArray();
        AiModel::where('provider_id', $providerRecord->id)
            ->whereNotIn('model_id', $remoteIds)
            ->update(['is_active' => false]);

        Log::info("AiModelSync: Synced {$synced} models for '{$providerSlug}'.");
        return $synced;
    }

    /**
     * Sync all configured providers.
     *
     * @return array<string, int> provider => models synced count
     */
    public function syncAllProviders(): array
    {
        $results = [];
        foreach (array_keys($this->providerConfigs) as $slug) {
            try {
                $results[$slug] = $this->syncProviderModels($slug);
            } catch (\Exception $e) {
                Log::error("AiModelSync: Failed to sync '{$slug}': " . $e->getMessage());
                $results[$slug] = 0;
            }
        }
        return $results;
    }

    /**
     * Resolve API key for provider from config or env.
     * For multi-key providers, picks the first active or uses DB keys later.
     */
    protected function resolveApiKey(string $slug): ?string
    {
        $keyConfig = config("ai-hub.api_keys.{$slug}", '');
        if (is_array($keyConfig)) {
            // For Cloudflare structure: need account_id + api_key
            return $keyConfig['api_key'] ?? null;
        }
        // Take first if comma-separated
        $keys = array_filter(array_map('trim', explode(',', (string)$keyConfig)));
        return $keys[0] ?? null;
    }
}
