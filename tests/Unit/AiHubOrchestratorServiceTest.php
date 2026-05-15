<?php

namespace Tests\Unit;

use App\Models\AiResponse;
use App\Services\AiHubOrchestratorService;
use App\Services\AiCacheManager;
use App\Services\AiAuditLogger;
use App\Services\AiProviders\CircuitBreaker;
use App\Services\AiProviders\MultiKeyProviderDecorator;
use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AiHubOrchestratorServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai-hub.default_provider' => 'google_gemini',
            'ai-hub.default_model' => 'gemini-2.5-flash',
            'ai-hub.providers' => [
                'google_gemini' => \App\Services\AiProviders\GoogleGeminiProvider::class,
                'openai' => \App\Services\AiProviders\OpenAiProvider::class,
            ],
            'ai-hub.api_keys' => [
                'google_gemini' => 'test-key',
                'openai' => 'test-key',
            ],
            'ai-hub.fallback_chains' => [
                'fast' => [
                    ['provider' => 'openai', 'models' => ['gpt-4o']],
                    ['provider' => 'google_gemini', 'models' => ['gemini-2.5-flash']],
                ],
            ],
            'ai-hub.multi_key_providers' => [],
        ]);
    }

    /** @test */
    public function execute_kill_switch_active_returns_error_response(): void
    {
        Cache::put('settings.ai_kill_switch', true);

        $cache = $this->mock(AiCacheManager::class);
        $audit = $this->mock(AiAuditLogger::class);
        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);
        $result = $orchestrator->execute([['role' => 'user', 'content' => 'Hello']]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('Kill-Switch', $result->error);

        Cache::forget('settings.ai_kill_switch');
    }

    /** @test */
    public function execute_cache_hit_returns_cached_response(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $cache->shouldReceive('makeKey')->andReturn('test-cache-key');
        $cache->shouldReceive('get')->andReturn([
            'content' => 'Cached response',
            'model' => 'gemini-2.5-flash',
            'provider' => 'google_gemini',
            'tokensIn' => 10,
            'tokensOut' => 20,
            'latencyMs' => 50,
            'error' => null,
            'costMicroCents' => 100,
            'raw' => [],
            'finishReason' => 'STOP',
            'safetyRatings' => [],
        ]);

        $audit = $this->mock(AiAuditLogger::class);
        $audit->shouldReceive('logResponse')->once();

        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);
        $result = $orchestrator->execute([['role' => 'user', 'content' => 'Hello']]);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('Cached response', $result->content);
    }

    /** @test */
    public function execute_circuit_breaker_open_skips_provider(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $cache->shouldReceive('makeKey')->andReturn('test-cache-key');
        $cache->shouldReceive('get')->andReturn(null);

        $audit = $this->mock(AiAuditLogger::class);

        $breaker = $this->mock(CircuitBreaker::class);
        $breaker->shouldReceive('allow')->andReturn(false);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);
        $result = $orchestrator->execute([['role' => 'user', 'content' => 'Hello']]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('All AI providers', $result->error);
    }

    /** @test */
    public function execute_fallback_chain_iteration(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $cache->shouldReceive('makeKey')->andReturn('test-cache-key');
        $cache->shouldReceive('get')->andReturn(null);
        $cache->shouldReceive('put')->once();

        $audit = $this->mock(AiAuditLogger::class);
        $audit->shouldReceive('logRequest')->once();
        $audit->shouldReceive('logResponse')->once();

        $breaker = $this->mock(CircuitBreaker::class);
        $breaker->shouldReceive('allow')->andReturn(true);
        $breaker->shouldReceive('recordSuccess')->once();

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);
        $result = $orchestrator->execute(
            [['role' => 'user', 'content' => 'Hello']],
            null,
            null,
            'fast'
        );

        // Will fail because provider class doesn't exist in test, but chain is attempted
        $this->assertFalse($result->isSuccess());
    }

    /** @test */
    public function execute_all_providers_fail_returns_error(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $cache->shouldReceive('makeKey')->andReturn('test-cache-key');
        $cache->shouldReceive('get')->andReturn(null);

        $audit = $this->mock(AiAuditLogger::class);
        $audit->shouldReceive('logRequest')->once();
        $audit->shouldReceive('logFailure')->once();

        $breaker = $this->mock(CircuitBreaker::class);
        $breaker->shouldReceive('allow')->andReturn(true);
        $breaker->shouldReceive('recordFailure')->once();

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);
        $result = $orchestrator->execute([['role' => 'user', 'content' => 'Hello']]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('All AI providers', $result->error);
    }

    /** @test */
    public function execute_multi_model_multiple_targets(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $cache->shouldReceive('makeKey')->andReturn('test-cache-key');
        $cache->shouldReceive('get')->andReturn(null);
        $cache->shouldReceive('put')->once();

        $audit = $this->mock(AiAuditLogger::class);
        $audit->shouldReceive('logRequest')->twice();
        $audit->shouldReceive('logResponse')->twice();

        $breaker = $this->mock(CircuitBreaker::class);
        $breaker->shouldReceive('allow')->andReturn(true);
        $breaker->shouldReceive('recordSuccess')->twice();

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);
        $results = $orchestrator->executeMultiModel(
            'Test prompt',
            ['openai:gpt-4o', 'google_gemini:gemini-2.5-flash']
        );

        $this->assertCount(2, $results);
        $this->assertArrayHasKey('openai:gpt-4o', $results);
        $this->assertArrayHasKey('google_gemini:gemini-2.5-flash', $results);
    }

    /** @test */
    public function resolve_chain_with_provider_and_model(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $audit = $this->mock(AiAuditLogger::class);
        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);

        $reflection = new \ReflectionClass($orchestrator);
        $method = $reflection->getMethod('resolveChain');
        $method->setAccessible(true);

        $result = $method->invoke($orchestrator, 'openai', 'gpt-4o', null);

        $this->assertEquals([['provider' => 'openai', 'models' => ['gpt-4o']]], $result);
    }

    /** @test */
    public function resolve_chain_with_chain_name(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $audit = $this->mock(AiAuditLogger::class);
        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);

        $reflection = new \ReflectionClass($orchestrator);
        $method = $reflection->getMethod('resolveChain');
        $method->setAccessible(true);

        $result = $method->invoke($orchestrator, null, null, 'fast');

        $this->assertEquals([
            ['provider' => 'openai', 'models' => ['gpt-4o']],
            ['provider' => 'google_gemini', 'models' => ['gemini-2.5-flash']],
        ], $result);
    }

    /** @test */
    public function resolve_chain_default_provider_fallback(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $audit = $this->mock(AiAuditLogger::class);
        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);

        $reflection = new \ReflectionClass($orchestrator);
        $method = $reflection->getMethod('resolveChain');
        $method->setAccessible(true);

        $result = $method->invoke($orchestrator, null, null, null);

        $this->assertEquals([['provider' => 'google_gemini', 'models' => ['gemini-2.5-flash']]], $result);
    }

    /** @test */
    public function get_embedding_kill_switch_check(): void
    {
        Cache::put('settings.ai_kill_switch', true);

        $cache = $this->mock(AiCacheManager::class);
        $audit = $this->mock(AiAuditLogger::class);
        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);
        $result = $orchestrator->getEmbedding('Hello world');

        $this->assertEquals([], $result);

        Cache::forget('settings.ai_kill_switch');
    }

    /** @test */
    public function build_provider_multi_key_provider_wrapping(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $audit = $this->mock(AiAuditLogger::class);
        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);

        $reflection = new \ReflectionClass($orchestrator);
        $method = $reflection->getMethod('buildProvider');
        $method->setAccessible(true);

        $result = $method->invoke($orchestrator, 'openai');

        $this->assertInstanceOf(MultiKeyProviderDecorator::class, $result);
    }

    /** @test */
    public function build_provider_single_key_provider(): void
    {
        $cache = $this->mock(AiCacheManager::class);
        $audit = $this->mock(AiAuditLogger::class);
        $breaker = $this->mock(CircuitBreaker::class);

        $orchestrator = new AiHubOrchestratorService($cache, $audit, $breaker);

        $reflection = new \ReflectionClass($orchestrator);
        $method = $reflection->getMethod('buildProvider');
        $method->setAccessible(true);

        $result = $method->invoke($orchestrator, 'cloudflare');

        $this->assertInstanceOf(\App\Services\AiProviders\CloudflareAiProvider::class, $result);
    }
}