<?php

namespace Tests\Feature;

use App\Models\AiApiKey;
use App\Models\AiProvider;
use App\Services\AiProviders\MultiKeyProviderDecorator;
use App\Services\AiProviders\OpenAiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiHubPersistenceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function key_cooldown_persists_across_decorator_instances(): void
    {
        // Setup: create a provider and key in the database
        $provider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key = AiApiKey::create([
            'provider_id' => $provider->id,
            'api_key' => encrypt('test-key-123'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        // First decorator instance marks the key as in cooldown
        $decorator1 = new MultiKeyProviderDecorator(
            new OpenAiProvider('dummy-key'),
            'openai'
        );

        // Manually trigger cooldown via markKeyFailure (simulating a 429)
        $reflection = new \ReflectionClass($decorator1);
        $markKeyFailure = $reflection->getMethod('markKeyFailure');
        $markKeyFailure->setAccessible(true);

        $aiError = new \App\Models\AiError([
            'message' => 'Rate limit exceeded',
            'http_code' => 429,
            'type' => 'rate_limit',
            'provider' => 'openai',
        ]);

        $markKeyFailure->invoke($decorator1, 0, $aiError);

        // Verify the key is now in cooldown in the database
        $key->refresh();
        $this->assertNotNull($key->cooldown_until, 'Key should have cooldown_until set after failure');
        $this->assertTrue($key->cooldown_until->isFuture(), 'Cooldown should be in the future');

        // Simulate process restart: create a NEW decorator instance
        // This proves cooldown state survives across instances
        $decorator2 = new MultiKeyProviderDecorator(
            new OpenAiProvider('dummy-key'),
            'openai'
        );

        $getAvailableKey = $reflection->getMethod('getAvailableKey');
        $getAvailableKey->setAccessible(true);

        // The key should still be in cooldown for the new instance
        $result = $getAvailableKey->invoke($decorator2);
        $this->assertNull($result, 'Key in cooldown should not be available to new decorator instance');

        // Cleanup: manually clear cooldown for test isolation
        $key->update(['cooldown_until' => null]);
    }

    /** @test */
    public function key_is_active_status_persists_across_instances(): void
    {
        $provider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key = AiApiKey::create([
            'provider_id' => $provider->id,
            'api_key' => encrypt('test-key-456'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        // First decorator marks key as disabled (401)
        $decorator1 = new MultiKeyProviderDecorator(
            new OpenAiProvider('dummy-key'),
            'openai'
        );

        $reflection = new \ReflectionClass($decorator1);
        $markKeyFailure = $reflection->getMethod('markKeyFailure');
        $markKeyFailure->setAccessible(true);

        $aiError = new \App\Models\AiError([
            'message' => 'Invalid API key',
            'http_code' => 401,
            'type' => 'auth_error',
            'provider' => 'openai',
        ]);

        $markKeyFailure->invoke($decorator1, 0, $aiError);

        // Verify key is disabled in DB
        $key->refresh();
        $this->assertFalse($key->is_active, 'Key should be disabled after 401');

        // New decorator instance should see the key as disabled
        $decorator2 = new MultiKeyProviderDecorator(
            new OpenAiProvider('dummy-key'),
            'openai'
        );

        $getAvailableKey = $reflection->getMethod('getAvailableKey');
        $getAvailableKey->setAccessible(true);

        $result = $getAvailableKey->invoke($decorator2);
        $this->assertNull($result, 'Disabled key should not be available to new decorator instance');

        // Cleanup
        $key->update(['is_active' => true, 'cooldown_until' => null]);
    }

    /** @test */
    public function expired_cooldown_key_becomes_available(): void
    {
        $provider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key = AiApiKey::create([
            'provider_id' => $provider->id,
            'api_key' => encrypt('test-key-789'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => now()->subSeconds(5), // Already expired
        ]);

        $decorator = new MultiKeyProviderDecorator(
            new OpenAiProvider('dummy-key'),
            'openai'
        );

        $reflection = new \ReflectionClass($decorator);
        $getAvailableKey = $reflection->getMethod('getAvailableKey');
        $getAvailableKey->setAccessible(true);

        // Expired cooldown should be cleared and key should be available
        $result = $getAvailableKey->invoke($decorator);
        $this->assertNotNull($result, 'Key with expired cooldown should become available');

        // Verify cooldown was cleared in DB
        $key->refresh();
        $this->assertNull($key->cooldown_until, 'Expired cooldown should be cleared from DB');

        // Cleanup
        $key->update(['cooldown_until' => null]);
    }
}