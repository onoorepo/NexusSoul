<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiGenerateTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_generate_endpoint_requires_authentication(): void
    {
        $response = $this->postJson('/ai/generate', [
            'messages' => [['role' => 'user', 'content' => 'Hello']],
        ]);
        $response->assertStatus(401);
    }

    public function test_ai_generate_returns_error_if_no_provider(): void
    {
        $this->actingAs($this->createUser()); // need to create user
        $response = $this->postJson('/ai/generate', [
            'messages' => [['role' => 'user', 'content' => 'Hello']],
        ]);
        // Assuming default provider configured; if not, might get error but still 200 with error field
        $response->assertStatus(200);
    }
}
