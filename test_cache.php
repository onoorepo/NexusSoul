<?php

require 'vendor/autoload.php';

$cache = new App\Services\AiCacheManager();
$key = $cache->makeKey('Test', 'm', 'p', []);
echo 'Key: ' . $key . PHP_EOL;
$cache->put($key, ['foo']);
$result = $cache->get($key);
echo 'Get result: ';
var_dump($result);
$cache->clear();
$result2 = $cache->get($key);
echo 'After clear: ';
var_dump($result2);
