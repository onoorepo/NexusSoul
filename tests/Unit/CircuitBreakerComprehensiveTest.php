<?php

namespace Tests\Unit;

use App\Services\AiProviders\CircuitBreaker;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class CircuitBreakerComprehensiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb();
    }

    protected function tearDown(): void
    {
        Redis::flushdb();
        parent::tearDown();
    }

    /** @test */
    public function allow_closed_state_allows_call(): void
    {
        $breaker = new CircuitBreaker(5, 300, 1);
        $this->assertTrue($breaker->allow('test:closed'));
    }

    /** @test */
    public function allow_open_state_blocks_call(): void
    {
        $breaker = new CircuitBreaker(2, 300, 1);
        $key = 'test:open';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);

        $this->assertFalse($breaker->allow($key));
    }

    /** @test */
    public function allow_half_open_state_allows_limited_calls(): void
    {
        $breaker = new CircuitBreaker(2, 1, 2);
        $key = 'test:halfopen';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);

        sleep(1);

        $result1 = $breaker->allow($key);
        $result2 = $breaker->allow($key);
        $result3 = $breaker->allow($key);

        $this->assertTrue($result1);
        $this->assertTrue($result2);
        $this->assertFalse($result3);
    }

    /** @test */
    public function recovery_timeout_transitions_to_half_open(): void
    {
        $breaker = new CircuitBreaker(2, 1, 1);
        $key = 'test:recovery';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);
        $this->assertFalse($breaker->allow($key));

        sleep(1);

        $result = $breaker->allow($key);
        $this->assertTrue($result);
        $this->assertEquals('half-open', $breaker->getState($key));
    }

    /** @test */
    public function record_success_transitions_to_closed_and_resets_counters(): void
    {
        $breaker = new CircuitBreaker(2, 300, 1);
        $key = 'test:success';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);
        sleep(1);
        $breaker->allow($key);

        $breaker->recordSuccess($key);

        $this->assertEquals('closed', $breaker->getState($key));
        $this->assertTrue($breaker->allow($key));
    }

    /** @test */
    public function record_failure_increments_failure_count(): void
    {
        $breaker = new CircuitBreaker(5, 300, 1);
        $key = 'test:failure_count';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);
        $breaker->recordFailure($key);

        $this->assertEquals('closed', $breaker->getState($key));
        $this->assertTrue($breaker->allow($key));
    }

    /** @test */
    public function record_failure_opens_circuit_at_threshold(): void
    {
        $breaker = new CircuitBreaker(3, 300, 1);
        $key = 'test:threshold';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);
        $breaker->recordFailure($key);

        $this->assertEquals('open', $breaker->getState($key));
        $this->assertFalse($breaker->allow($key));
    }

    /** @test */
    public function record_failure_reopens_circuit_in_half_open(): void
    {
        $breaker = new CircuitBreaker(2, 1, 1);
        $key = 'test:reopen';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);
        sleep(1);
        $breaker->allow($key);

        $breaker->recordFailure($key);

        $this->assertEquals('open', $breaker->getState($key));
    }

    /** @test */
    public function reset_clears_redis_key(): void
    {
        $breaker = new CircuitBreaker(2, 300, 1);
        $key = 'test:reset';

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);

        $breaker->reset($key);

        $this->assertEquals('closed', $breaker->getState($key));
        $this->assertTrue($breaker->allow($key));
    }

    /** @test */
    public function get_all_states_returns_all_circuit_states(): void
    {
        $breaker = new CircuitBreaker(2, 300, 1);

        $breaker->recordFailure('provider1:model1');
        $breaker->recordFailure('provider1:model1');
        $breaker->recordFailure('provider2:model2');
        $breaker->recordFailure('provider2:model2');

        $states = $breaker->getAllStates();

        $this->assertArrayHasKey('provider1:model1', $states);
        $this->assertArrayHasKey('provider2:model2', $states);
        $this->assertEquals('open', $states['provider1:model1']['state']);
    }

    /** @test */
    public function load_state_json_decode_error_handling(): void
    {
        $breaker = new CircuitBreaker(5, 300, 1);
        $key = 'test:json_error';

        Redis::setex($breaker->getRedisKey($key), 3600, 'invalid json{{{');

        $result = $breaker->allow($key);
        $this->assertTrue($result);
    }

    /** @test */
    public function circuit_state_persists_across_instances(): void
    {
        $breaker1 = new CircuitBreaker(2, 300, 1);
        $key = 'test:persist';

        $breaker1->recordFailure($key);
        $breaker1->recordFailure($key);

        $breaker2 = new CircuitBreaker(2, 300, 1);
        $result = $breaker2->allow($key);

        $this->assertFalse($result);
    }

    /** @test */
    public function get_state_returns_current_state(): void
    {
        $breaker = new CircuitBreaker(2, 300, 1);
        $key = 'test:getstate';

        $this->assertEquals('closed', $breaker->getState($key));

        $breaker->recordFailure($key);
        $breaker->recordFailure($key);

        $this->assertEquals('open', $breaker->getState($key));
    }
}