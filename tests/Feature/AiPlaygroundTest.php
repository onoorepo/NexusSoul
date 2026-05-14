<?php

namespace Tests\Feature;

use Livewire\Livewire;
use App\Livewire\AiPlayground;
use Tests\TestCase;

class AiPlaygroundTest extends TestCase
{
    public function test_playground_loads(): void
    {
        $this->actingAs($this->createUser());
        Livewire::test(AiPlayground::class)
            ->assertSet('availableProviders', [])
            ->assertSet('selectedProvider', 'google_gemini'); // default
    }

    public function test_playground_can_generate(): void
    {
        // This test would mock the orchestrator to avoid external API calls.
        $this->markTestSkipped('Integration with external AI providers requires network mocking.');
    }
}
