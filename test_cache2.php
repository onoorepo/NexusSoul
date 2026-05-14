<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\AiCacheManager;
use Illuminate\Support\Facades\Cache;

// Create a mock store to see what's happening
Cache::shouldReceive('getRedis')
    ->andReturnSelf()
    ->shouldReceive('scan')
    ->andReturn([1, ['aihub:resp:test1', 'aihub:resp:test2']])
    ->andReturn([0, []])
    ->shouldReceive('del')
    ->with(['aihub:resp:test1', 'aihub:resp:test2'])
    ->andReturnTrue();

$cache = new AiCacheManager();
$key = $cache->makeKey('Test', 'm', 'p', []);
echo "Test key: $key\n";

// Put something in cache
Cache::shouldReceive('put')
    ->with($key, ['foo'], 14400)
    ->andReturnTrue();

// Mock get to return our test data
Cache::shouldReceive('get')
    ->with($key)
    ->andReturn(['foo'])
    ->andReturnNull(); // Second call after clear should return null

echo "Before clear: ";
$result = $cache->get($key);
var_dump($result);

// Clear cache
$cache->clear();

echo "After clear: ";
$result2 = $cache->get($key);
var_dump($result2);
