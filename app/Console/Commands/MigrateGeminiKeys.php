<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GeminiApiKey as LegacyGeminiKey;
use App\Models\AiProvider;
use App\Models\AiApiKey;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;

class MigrateGeminiKeys extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nexussoul:migrate-gemini-keys';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate legacy Gemini API keys to the new AI Hub structure';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Gemini API keys migration to AI Hub...');

        // 1. Locate or create the 'google-gemini' provider
        $provider = AiProvider::firstOrCreate(
            ['slug' => 'google_gemini'],
            [
                'name' => 'Google Gemini',
                'is_active' => true,
                'config' => json_encode([])
            ]
        );

        if ($provider->wasRecentlyCreated) {
            $this->info("Created new 'google_gemini' provider record with ID: {$provider->id}");
        } else {
            $this->info("Found existing 'google_gemini' provider with ID: {$provider->id}");
        }

        // 2. Fetch all records from the legacy gemini_api_keys table
        $legacyKeys = LegacyGeminiKey::all();
        $totalKeys = $legacyKeys->count();

        if ($totalKeys === 0) {
            $this->warn('No legacy Gemini API keys found to migrate.');
            return 0;
        }

        $this->info("Found {$totalKeys} legacy Gemini API key(s) to migrate.");

        // 3. Migrate each key
        $migratedCount = 0;
        $skippedCount = 0;

        foreach ($legacyKeys as $legacyKey) {
            try {
                // Skip if key is empty
                if (empty($legacyKey->api_key)) {
                    $this->warn("Skipping empty key in slot {$legacyKey->slot}");
                    $skippedCount++;
                    continue;
                }

                // Check if key already exists in new system (by checking if any key exists for this provider)
                $existingKey = AiApiKey::where('provider_id', $provider->id)
                    ->where('api_key', Crypt::encryptString($legacyKey->api_key))
                    ->first();

                if ($existingKey) {
                    $this->info("Key in slot {$legacyKey->slot} already exists in new system (ID: {$existingKey->id}). Skipping.");
                    $skippedCount++;
                    continue;
                }

                // Encrypt and transfer to new ai_api_keys table
                $encryptedKey = Crypt::encryptString($legacyKey->api_key);

                $newKey = AiApiKey::create([
                    'provider_id' => $provider->id,
                    'api_key' => $encryptedKey,
                    'slot' => $legacyKey->slot,
                    'is_active' => $legacyKey->is_active,
                    'cooldown_until' => null,
                    'last_used_at' => $legacyKey->last_used_at ?: null,
                    'usage_count' => $legacyKey->usage_count ?? 0,
                ]);

                $this->info("Migrated key from slot {$legacyKey->slot} to new AI Hub (ID: {$newKey->id})");
                $migratedCount++;

                // Log to audit if needed
                Log::info("Migrated Gemini API key from legacy system", [
                    'legacy_slot' => $legacyKey->slot,
                    'new_key_id' => $newKey->id,
                    'provider_id' => $provider->id
                ]);

            } catch (\Exception $e) {
                $this->error("Failed to migrate key in slot {$legacyKey->slot}: {$e->getMessage()}");
                Log::error("Failed to migrate Gemini API key from legacy system", [
                    'legacy_slot' => $legacyKey->slot,
                    'error' => $e->getMessage()
                ]);
                $skippedCount++;
            }
        }

        // 4. Summary
        $this->line('');
        $this->info('Migration completed!');
        $this->info("  - Total legacy keys processed: {$totalKeys}");
        $this->info("  - Successfully migrated: {$migratedCount}");
        $this->info("  - Skipped/failed: {$skippedCount}");

        if ($migratedCount > 0) {
            $this->info("Legacy Gemini API keys have been successfully migrated to the new AI Hub system.");
            $this->warn('Remember to update your .env file to use the new AI_HUB configuration instead of legacy Gemini settings.');
        } else {
            $this->warn('No keys were migrated. Please check your legacy data.');
        }

        return $migratedCount > 0 ? 0 : 1;
    }
}