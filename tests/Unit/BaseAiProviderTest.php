<?php

namespace Tests\Unit;

use App\Models\AiResponse;
use App\Services\AiProviders\BaseAiProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Test double for BaseAiProvider.
 */
class TestAiProvider extends BaseAiProvider
{
    protected function getBaseUrl(): string
    {
        return 'https://api.test.com';
    }

    protected function getAuthHeaders(): array
    {
        return ['Authorization' => 'Bearer test-key'];
    }

    protected function buildRequestPayload(string $model, array $messages, array $options): array
    {
        return [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.7,
        ];
    }

    protected function parseResponse(array $response, string $model): AiResponse
    {
        return new AiResponse(
            content: $response['choices'][0]['message']['content'] ?? '',
            model: $model,
            provider: $this->providerName,
            tokensIn: $response['usage']['prompt_tokens'] ?? 0,
            tokensOut: $response['usage']['completion_tokens'] ?? 0,
            latencyMs: 0,
            raw: $response
        );
    }

    protected function parseModelsResponse(array $response): array
    {
        return array_map(fn($m) => ['id' => $m['id'], 'displayName' => $m['id']], $response['data'] ?? []);
    }

    protected function getGenerateEndpoint(string $model): string
    {
        return '/v1/chat/completions';
    }

    protected function getEmbeddingEndpoint(string $model): string
    {
        return '/v1/embeddings';
    }

    protected function buildEmbeddingPayload(string $model, string $text): array
    {
        return ['model' => $model, 'input' => $text];
    }

    protected function parseEmbeddingResponse(array $response): array
    {
        return $response['data'][0]['embedding'] ?? [];
    }

    public function getDefaultModels(): array
    {
        return ['test-model-1', 'test-model-2'];
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function getHealthStatus(): string
    {
        return 'healthy';
    }
}

class BaseAiProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /** @test */
    public function generate_content_successful_response(): void
    {
        Http::fake([
            'api.test.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Hello from AI!']]
                ],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20],
            ], 200),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->generateContent('test-model', [
            ['role' => 'user', 'content' => 'Hello']
        ]);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('Hello from AI!', $result->content);
        $this->assertEquals(10, $result->tokensIn);
        $this->assertEquals(20, $result->tokensOut);
    }

    /** @test */
    public function generate_content_http_429_retry(): void
    {
        Http::fake([
            'api.test.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'Rate limit']], 429)
                ->push([
                    'choices' => [
                        ['message' => ['content' => 'Success after retry']]
                    ],
                    'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20],
                ], 200),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->generateContent('test-model', [
            ['role' => 'user', 'content' => 'Hello']
        ], ['max_retries' => 3, 'retry_delay' => 0]);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('Success after retry', $result->content);
    }

    /** @test */
    public function generate_content_http_500_retry(): void
    {
        Http::fake([
            'api.test.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'Server error']], 500)
                ->push([
                    'choices' => [
                        ['message' => ['content' => 'Success after retry']]
                    ],
                    'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 20],
                ], 200),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->generateContent('test-model', [
            ['role' => 'user', 'content' => 'Hello']
        ], ['max_retries' => 3, 'retry_delay' => 0]);

        $this->assertTrue($result->isSuccess());
    }

    /** @test */
    public function generate_content_non_retryable_error_returns_error(): void
    {
        Http::fake([
            'api.test.com/*' => Http::response([
                'error' => ['message' => 'Invalid request']
            ], 400),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->generateContent('test-model', [
            ['role' => 'user', 'content' => 'Hello']
        ]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('Invalid request', $result->error);
    }

    /** @test */
    public function generate_content_max_retries_exceeded(): void
    {
        Http::fake([
            'api.test.com/*' => Http::response([
                'error' => ['message' => 'Rate limit exceeded']
            ], 429),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->generateContent('test-model', [
            ['role' => 'user', 'content' => 'Hello']
        ], ['max_retries' => 2, 'retry_delay' => 0]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('Max retries exceeded', $result->error);
    }

    /** @test */
    public function get_embedding_successful_embedding(): void
    {
        Http::fake([
            'api.test.com/*' => Http::response([
                'data' => [
                    ['embedding' => [0.1, 0.2, 0.3, 0.4, 0.5]]
                ]
            ], 200),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->getEmbedding('test-model', 'Hello world');

        $this->assertNotEmpty($result);
        $this->assertEquals([0.1, 0.2, 0.3, 0.4, 0.5], $result);
    }

    /** @test */
    public function get_embedding_empty_result_handling(): void
    {
        Http::fake([
            'api.test.com/*' => Http::response([
                'data' => []
            ], 200),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->getEmbedding('test-model', 'Hello world');

        $this->assertEquals([], $result);
    }

    /** @test */
    public function list_models_cache_hit(): void
    {
        Cache::put('aihub:provider:test-provider:models', [
            ['id' => 'cached-model', 'displayName' => 'Cached Model']
        ], 3600);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->listModels();

        $this->assertEquals([['id' => 'cached-model', 'displayName' => 'Cached Model']], $result);
    }

    /** @test */
    public function list_models_api_failure_returns_defaults(): void
    {
        Http::fake([
            'api.test.com/*' => Http::response([], 500),
        ]);

        $provider = new TestAiProvider('test-provider');
        $result = $provider->listModels();

        $this->assertEquals(['test-model-1', 'test-model-2'], $result);
    }

    /** @test */
    public function should_retry_status_code_429(): void
    {
        $provider = new TestAiProvider('test-provider');
        $reflection = new \ReflectionClass($provider);
        $method = $reflection->getMethod('shouldRetry');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($provider, 429, 'Rate limit', 0, 3));
    }

    /** @test */
    public function should_retry_status_code_500(): void
    {
        $provider = new TestAiProvider('test-provider');
        $reflection = new \ReflectionClass($provider);
        $method = $reflection->getMethod('shouldRetry');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($provider, 500, 'Server error', 0, 3));
    }

    /** @test */
    public function should_retry_status_code_502(): void
    {
        $provider = new TestAiProvider('test-provider');
        $reflection = new \ReflectionClass($provider);
        $method = $reflection->getMethod('shouldRetry');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($provider, 502, 'Bad gateway', 0, 3));
    }

    /** @test */
    public function should_retry_status_code_503(): void
    {
        $provider = new TestAiProvider('test-provider');
        $reflection = new \ReflectionClass($provider);
        $method = $reflection->getMethod('shouldRetry');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($provider, 503, 'Service unavailable', 0, 3));
    }

    /** @test */
    public function should_retry_status_code_504(): void
    {
        $provider = new TestAiProvider('test-provider');
        $reflection = new \ReflectionClass($provider);
        $method = $reflection->getMethod('shouldRetry');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($provider, 504, 'Gateway timeout', 0, 3));
    }

    /** @test */
    public function should_retry_error_message_patterns(): void
    {
        $provider = new TestAiProvider('test-provider');
        $reflection = new \ReflectionClass($provider);
        $method = $reflection->getMethod('shouldRetry');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($provider, 500, 'rate limit exceeded', 0, 3));
        $this->assertTrue($method->invoke($provider, 500, 'Please try again', 0, 3));
        $this->assertTrue($method->invoke($provider, 500, 'temporarily unavailable', 0, 3));
    }
}