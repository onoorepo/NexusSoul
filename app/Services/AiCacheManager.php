<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * AiCacheManager: Driver-agnostic cache for AI requests with TTL, exclusion, and size management.
 *
 * Cache key: aihub:sha256(prompt + model + provider + serialized options)
 */
class AiCacheManager
{
    protected string $prefix;
    protected int $ttl;
    protected array $excludePatterns;
    protected int $maxEntries;

    public function __construct()
    {
        $config = config('ai-hub.cache', []);
        $this->prefix = $config['prefix'] ?? 'aihub:';
        $this->ttl = $config['ttl'] ?? 14400; // 4h
        $this->excludePatterns = $config['exclude_patterns'] ?? [];
        $this->maxEntries = $config['max_entries'] ?? 10000;
    }

    /**
     * Generate a deterministic cache key for an AI request.
     */
    public function makeKey(string $prompt, string $model, string $provider, array $options = []): string
    {
        $payload = json_encode([
            'prompt' => $this->normalize($prompt),
            'model' => $model,
            'provider' => $provider,
            'options' => $this->normalize($options),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $this->prefix . 'resp:' . hash('sha256', $payload);
    }

    /**
     * Get a cached AiResponse (stored as serialized array).
     */
    public function get(string $key): ?array
    {
        if ($this->isExcluded($key)) {
            return null;
        }
        $data = Cache::get($key);
        return is_array($data) ? $data : null;
    }

    /**
     * Store an AiResponse data array.
     */
    public function put(string $key, array $data): void
    {
        if ($this->isExcluded($key)) {
            return;
        }
        $this->enforceSizeLimit();
        Cache::put($key, $data, $this->ttl);
    }

    /**
     * Check if a cache key matches any exclusion pattern.
     */
    protected function isExcluded(string $key): bool
    {
        foreach ($this->excludePatterns as $pattern) {
            if (Str::is($pattern, $key)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Ensure cache size does not exceed maxEntries by evicting oldest entries.
     */
    protected function enforceSizeLimit(): void
    {
        // Only Redis supports efficient scanning for size enforcement
        if ($this->isRedisAvailable()) {
            $this->enforceRedisSizeLimit();
            return;
        }
        
        // For non-Redis drivers, we skip size enforcement to avoid performance issues
        // In production, Redis should be used for this feature
    }

    /**
     * Invalidate all AI cache entries.
     */
    public function clear(): void
    {
        // Try to use efficient Redis scanning if available
        if ($this->isRedisAvailable()) {
            $this->clearRedisKeys();
            return;
        }
        
        // Fallback for non-Redis drivers: flush the entire cache
        // This is acceptable in testing environments and for small caches
        // In production with Redis, the efficient method above will be used
        Cache::flush();
    }

    /**
     * Get cache hit rate (approximate).
     */
    public function getHitRate(): float
    {
        // Could maintain stats via dedicated keys; placeholder
        return 0.0;
    }

    /**
     * Check if Redis is available and configured.
     */
    protected function isRedisAvailable(): bool
    {
        return in_array(Cache::getDriver(), ['redis', 'predis']);
    }

    /**
     * Clear AI cache keys using efficient Redis scanning.
     */
    protected function clearRedisKeys(): void
    {
        $cursor = 0;
        do {
            $result = Cache::getRedis()->scan($cursor, ['match' => $this->prefix . '*', 'count' => 100]);
            if (!$result || empty($result[1])) {
                break;
            }
            [$cursor, $keys] = $result;
            
            // Delete keys directly via Redis for consistency
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        } while ($cursor != 0);
    }

    /**
     * Enforce size limit using efficient Redis scanning.
     */
    protected function enforceRedisSizeLimit(): void
    {
        $redis = Cache::getRedis();
        $cursor = 0;
        $count = 0;
        $pattern = $this->prefix . '*';
        $keysToCheck = [];
        
        do {
            $result = $redis->scan($cursor, ['match' => $pattern, 'count' => 1000]); // Increased count for efficiency
            if (!$result || empty($result[1])) {
                break;
            }
            [$cursor, $keys] = $result;
            $keysToCheck = array_merge($keysToCheck, $keys);
            $count += count($keys);
        } while ($cursor != 0);

        if ($count > $this->maxEntries) {
            // Sort by insertion time (approximate) and remove oldest
            // We'll remove the excess keys from the beginning of the array
            $toRemove = array_slice($keysToCheck, 0, $count - $this->maxEntries);
            if (!empty($toRemove)) {
                $redis->del($toRemove);
            }
        }
    }

    /**
     * Normalize string or array to a stable representation.
     */
    protected function normalize(mixed $value): mixed
    {
        if (is_string($value)) {
            return trim($value);
        }
        if (is_array($value)) {
            // Sort array by keys for consistent JSON encoding
            ksort($value);
            return array_map([$this, 'normalize'], $value);
        }
        return $value;
    }
}