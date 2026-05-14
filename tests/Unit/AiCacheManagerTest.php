<?php

namespace Tests\Unit;

use App\Services\AiCacheManager;
use Tests\TestCase;

class AiCacheManagerTest extends TestCase
{
    public function test_make_key_is_deterministic(): void
    {
        $cache = new AiCacheManager();
        $key1 = $cache->makeKey('Hello world', 'gpt-4', 'openai', ['temp' => 0.7]);
        $key2 = $cache->makeKey('Hello world', 'gpt-4', 'openai', ['temp' => 0.7]);
        $this->assertSame($key1, $key2);
    }

    public function test_cache_put_and_get(): void
    {
        $cache = new AiCacheManager();
        $key = $cache->makeKey('Test prompt', 'model', 'provider', []);
        $data = ['content' => 'Response', 'tokensIn' => 10, 'tokensOut' => 5];
        $cache->put($key, $data);
        $this->assertSame($data, $cache->get($key));
    }

    public function test_cache_clear_removes_entries(): void
    {
        $cache = new AiCacheManager();
        $key = $cache->makeKey('Test', 'm', 'p', []);
        $cache->put($key, ['foo']);
        $this->assertNotNull($cache->get($key));
        $cache->clear();
        $this->assertNull($cache->get($key));
    }
}
