<?php

namespace Tests\Unit;

use App\Models\AiApiKey;
use App\Models\AiError;
use App\Models\AiProvider;
use App\Models\AiResponse;
use App\Services\AiProviders\MultiKeyProviderDecorator;
use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class MultiKeyProviderDecoratorTest extends TestCase
{
    /** @test */
    public function generate_content_key_rotation_on_429(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key1 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $key2 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-2'),
            'slot' => 2,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $provider->expects($this->exactly(2))
            ->method('generateContent')
            ->willReturnOnConsecutiveCalls(
                new AiResponse('', 'gpt-4', 'openai', 10, 0, 0, 'Rate limit', 0, [], 429),
                new AiResponse('Success', 'gpt-4', 'openai', 10, 20, 0)
            );

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->generateContent('gpt-4', [['role' => 'user', 'content' => 'Hello']]);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('Success', $result->content);

        $key1->refresh();
        $this->assertNotNull($key1->cooldown_until);
    }

    /** @test */
    public function generate_content_key_rotation_on_403(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key1 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $key2 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-2'),
            'slot' => 2,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $provider->expects($this->exactly(2))
            ->method('generateContent')
            ->willReturnOnConsecutiveCalls(
                new AiResponse('', 'gpt-4', 'openai', 10, 0, 0, 'Quota exceeded', 0, [], 403),
                new AiResponse('Success', 'gpt-4', 'openai', 10, 20, 0)
            );

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->generateContent('gpt-4', [['role' => 'user', 'content' => 'Hello']]);

        $this->assertTrue($result->isSuccess());

        $key1->refresh();
        $this->assertNotNull($key1->cooldown_until);
    }

    /** @test */
    public function generate_content_key_disabled_on_401(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key1 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $key2 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-2'),
            'slot' => 2,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $provider->expects($this->exactly(2))
            ->method('generateContent')
            ->willReturnOnConsecutiveCalls(
                new AiResponse('', 'gpt-4', 'openai', 10, 0, 0, 'Invalid API key', 0, [], 401),
                new AiResponse('Success', 'gpt-4', 'openai', 10, 20, 0)
            );

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->generateContent('gpt-4', [['role' => 'user', 'content' => 'Hello']]);

        $this->assertTrue($result->isSuccess());

        $key1->refresh();
        $this->assertFalse($key1->is_active);
    }

    /** @test */
    public function generate_content_all_keys_exhausted(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => now()->addHour(),
        ]);

        AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-2'),
            'slot' => 2,
            'is_active' => false,
            'cooldown_until' => null,
        ]);

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->generateContent('gpt-4', [['role' => 'user', 'content' => 'Hello']]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('exhausted', $result->error);
    }

    /** @test */
    public function get_embedding_key_rotation_on_failure(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key1 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $key2 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-2'),
            'slot' => 2,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $provider->expects($this->exactly(2))
            ->method('getEmbedding')
            ->willReturnOnConsecutiveCalls(
                [],
                [0.1, 0.2, 0.3]
            );

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->getEmbedding('text-embedding', 'Hello');

        $this->assertEquals([0.1, 0.2, 0.3], $result);
    }

    /** @test */
    public function get_available_key_skips_cooldown_keys(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => now()->addHour(),
        ]);

        $key2 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-2'),
            'slot' => 2,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');

        $reflection = new \ReflectionClass($decorator);
        $method = $reflection->getMethod('getAvailableKey');
        $method->setAccessible(true);

        $result = $method->invoke($decorator);

        $this->assertNotNull($result);
        $this->assertEquals('key-2', $result[0]);
    }

    /** @test */
    public function get_available_key_skips_disabled_keys(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => false,
            'cooldown_until' => null,
        ]);

        $key2 = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-2'),
            'slot' => 2,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');

        $reflection = new \ReflectionClass($decorator);
        $method = $reflection->getMethod('getAvailableKey');
        $method->setAccessible(true);

        $result = $method->invoke($decorator);

        $this->assertNotNull($result);
        $this->assertEquals('key-2', $result[0]);
    }

    /** @test */
    public function mark_key_failure_401_disables_key(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');

        $reflection = new \ReflectionClass($decorator);
        $method = $reflection->getMethod('markKeyFailure');
        $method->setAccessible(true);

        $error = new AiError('Invalid key', 401, 'auth_error', 'openai');
        $method->invoke($decorator, 0, $error);

        $key->refresh();
        $this->assertFalse($key->is_active);
    }

    /** @test */
    public function mark_key_failure_429_sets_cooldown(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        $key = AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');

        $reflection = new \ReflectionClass($decorator);
        $method = $reflection->getMethod('markKeyFailure');
        $method->setAccessible(true);

        $error = new AiError('Rate limit', 429, 'rate_limit', 'openai');
        $method->invoke($decorator, 0, $error);

        $key->refresh();
        $this->assertNotNull($key->cooldown_until);
        $this->assertTrue($key->cooldown_until->isFuture());
    }

    /** @test */
    public function get_health_status_returns_healthy(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => true,
            'cooldown_until' => null,
        ]);

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->getHealthStatus();

        $this->assertEquals('healthy', $result);
    }

    /** @test */
    public function get_health_status_returns_unhealthy(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        AiApiKey::create([
            'provider_id' => $dbProvider->id,
            'api_key' => encrypt('key-1'),
            'slot' => 1,
            'is_active' => false,
            'cooldown_until' => null,
        ]);

        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->getHealthStatus();

        $this->assertEquals('unhealthy', $result);
    }

    /** @test */
    public function get_health_status_returns_no_keys(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('getName')->willReturn('openai');

        $dbProvider = AiProvider::create([
            'slug' => 'openai',
            'name' => 'OpenAI',
            'is_active' => true,
            'config' => json_encode([]),
        ]);

        // No keys created
        $decorator = new MultiKeyProviderDecorator($provider, 'openai');
        $result = $decorator->getHealthStatus();

        $this->assertEquals('no_keys', $result);
    }
}