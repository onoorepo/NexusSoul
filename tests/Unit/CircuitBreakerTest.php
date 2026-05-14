<?php

namespace Tests\Unit;

use App\Services\AiProviders\CircuitBreaker;
use Tests\TestCase;

class CircuitBreakerTest extends TestCase
{
    public function test_circuit_opens_after_threshold_failures(): void
    {
        $breaker = new CircuitBreaker(3, 300, 1); // 3 failures threshold

        $key = 'test:model';
        for ($i = 1; $i <= 3; $i++) {
            $allowed = $breaker->allow($key);
            $this->assertTrue($allowed, "Attempt {$i} should be allowed before threshold");
            $breaker->recordFailure($key);
        }

        // After 3 failures, circuit should be open
        $allowed = $breaker->allow($key);
        $this->assertFalse($allowed, 'Circuit should be open after threshold failures');
    }

    public function test_circuit_resets_after_success(): void
    {
        $breaker = new CircuitBreaker(2, 300, 1);

        $key = 'test:model';
        $breaker->recordFailure($key);
        $breaker->recordFailure($key);
        $this->assertFalse($breaker->allow($key));

        // Manually reset or simulate success after cooldown?
        $breaker->recordSuccess($key);
        $this->assertTrue($breaker->allow($key));
    }
}
