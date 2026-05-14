<?php

namespace App\Services\AiProviders;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

/**
 * Circuit breaker with Redis persistence for distributed systems.
 * State is shared across all workers/containers via Redis.
 */
class CircuitBreaker
{
    protected int $failureThreshold;
    protected int $recoveryTimeout; // seconds
    protected int $halfOpenMaxCalls;
    protected string $redisPrefix;
    protected int $ttl; // TTL for Redis keys in seconds

    public function __construct(
        int $failureThreshold = 5,
        int $recoveryTimeout = 300,
        int $halfOpenMaxCalls = 1,
        ?string $redisPrefix = null,
        int $ttl = 86400 // 24 hours default TTL
    ) {
        $this->failureThreshold = $failureThreshold;
        $this->recoveryTimeout = $recoveryTimeout;
        $this->halfOpenMaxCalls = $halfOpenMaxCalls;
        $this->redisPrefix = $redisPrefix ?? 'circuit_breaker:';
        $this->ttl = $ttl;
    }

    /**
     * Get Redis key for circuit state
     */
    protected function getRedisKey(string $key): string
    {
        return $this->redisPrefix . $key;
    }

    /**
     * Load state from Redis
     */
    protected function loadState(string $key): array
    {
        $redisKey = $this->getRedisKey($key);
        $data = Redis::get($redisKey);
        
        if ($data === null) {
            return [
                'state' => 'closed',
                'failureCount' => 0,
                'lastFailureTime' => null,
                'lastSuccessTime' => null,
                'halfOpenCalls' => 0,
            ];
        }

        try {
            $decoded = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
            // Ensure all required fields exist
            return array_merge([
                'state' => 'closed',
                'failureCount' => 0,
                'lastFailureTime' => null,
                'lastSuccessTime' => null,
                'halfOpenCalls' => 0,
            ], $decoded);
        } catch (\Exception $e) {
            Log::error("CircuitBreaker: Failed to decode state for key '{$key}': " . $e->getMessage());
            return [
                'state' => 'closed',
                'failureCount' => 0,
                'lastFailureTime' => null,
                'lastSuccessTime' => null,
                'halfOpenCalls' => 0,
            ];
        }
    }

    /**
     * Save state to Redis
     */
    protected function saveState(string $key, array $state): void
    {
        $redisKey = $this->getRedisKey($key);
        try {
            Redis::setex($redisKey, $this->ttl, json_encode($state));
        } catch (\Exception $e) {
            Log::error("CircuitBreaker: Failed to save state for key '{$key}': " . $e->getMessage());
        }
    }

    /**
     * Check if a call for the given key (provider:model) is allowed.
     */
    public function allow(string $key): bool
    {
        $state = $this->loadState($key);

        if ($state['state'] === 'open') {
            // Check if recovery timeout has passed → half-open
            if ($state['lastFailureTime'] && time() - $state['lastFailureTime'] >= $this->recoveryTimeout) {
                $state['state'] = 'half-open';
                $state['halfOpenCalls'] = 0; // Reset half-open call counter
                $this->saveState($key, $state);
                return true;
            }
            return false;
        }

        if ($state['state'] === 'half-open') {
            // Allow only limited calls in half-open
            if ($state['halfOpenCalls'] < $this->halfOpenMaxCalls) {
                $state['halfOpenCalls']++;
                $this->saveState($key, $state);
                return true;
            }
            return false;
        }

        // closed → allow
        return true;
    }

    public function recordSuccess(string $key): void
    {
        $state = $this->loadState($key);
        
        // Success in half-open state closes the circuit
        $state['state'] = 'closed';
        $state['failureCount'] = 0;
        $state['lastSuccessTime'] = time();
        $state['halfOpenCalls'] = 0;
        
        $this->saveState($key, $state);
    }

    public function recordFailure(string $key): void
    {
        $state = $this->loadState($key);
        
        $state['failureCount']++;
        $state['lastFailureTime'] = time();

        if ($state['state'] === 'half-open') {
            // Failure in half-open state reopens the circuit immediately
            $state['state'] = 'open';
            Log::warning("CircuitBreaker: Circuit reopened for key '{$key}' after failure in half-open state.");
        } elseif ($state['failureCount'] >= $this->failureThreshold) {
            $state['state'] = 'open';
            Log::warning("CircuitBreaker: Circuit OPEN for key '{$key}' after {$state['failureCount']} failures.");
        }

        $this->saveState($key, $state);
    }

    public function getState(string $key): string
    {
        $state = $this->loadState($key);
        return $state['state'];
    }

    public function reset(string $key): void
    {
        $redisKey = $this->getRedisKey($key);
        Redis::del($redisKey);
    }

    /**
     * Get all circuit states from Redis (for monitoring)
     */
    public function getAllStates(): array
    {
        $pattern = $this->redisPrefix . '*';
        $keys = Redis::keys($pattern);
        $states = [];
        
        foreach ($keys as $redisKey) {
            $data = Redis::get($redisKey);
            if ($data) {
                try {
                    $decoded = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
                    $circuitKey = str_replace($this->redisPrefix, '', $redisKey);
                    $states[$circuitKey] = $decoded;
                } catch (\Exception $e) {
                    // Skip invalid entries
                }
            }
        }
        
        return $states;
    }
}
