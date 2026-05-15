<?php

namespace Tests\Unit;

use App\Ai\Agents\NexusAgent;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\AgentTask;
use App\Models\AiResponse;
use App\Services\AiHubOrchestratorService;
use App\Services\AiPromptBuilder;
use App\Ai\Tools\NexusToolbox;
use App\Services\MissionRegistryService;
use App\Services\ContactHubService;
use App\Services\SystemInstructionService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

use Illuminate\Foundation\Testing\RefreshDatabase;

class NexusAgentTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        Cache::put('system_instruction', 'You are Nexus, an AI assistant.');
    }

    /** @test */
    public function chat_with_contact_returns_text_and_reasoning(): void
    {
        $contact = new Contact(['phone_number' => '+15551234567', 'name' => 'Test User']);
        $contact->id = 1;

        $conversation = new Conversation(['contact_id' => 1]);
        $conversation->id = 1;
        $conversation->setRelation('contact', $contact);

        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $orchestrator->shouldReceive('execute')
            ->once()
            ->andReturn(new AiResponse(
                content: 'Hello! How can I help you today?',
                model: 'gemini-2.5-flash',
                provider: 'google_gemini',
                tokensIn: 10,
                tokensOut: 15,
                latencyMs: 100,
                finishReason: 'STOP'
            ));

        $agent = $this->createAgent($orchestrator);
        $result = $agent->chat($conversation, 'Hello there!');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('text', $result);
        $this->assertArrayHasKey('reasoning', $result);
        $this->assertEquals('Hello! How can I help you today?', $result['text']);
    }

    /** @test */
    public function chat_without_contact_handles_gracefully(): void
    {
        $conversation = new Conversation(['contact_id' => null]);
        $conversation->id = 1;
        $conversation->setRelation('contact', null);

        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $orchestrator->shouldReceive('execute')
            ->once()
            ->andReturn(new AiResponse(
                content: 'Hello!',
                model: 'gemini-2.5-flash',
                provider: 'google_gemini',
                tokensIn: 10,
                tokensOut: 15,
                latencyMs: 100
            ));

        $agent = $this->createAgent($orchestrator);
        $result = $agent->chat($conversation, 'Hello there!');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('text', $result);
        $this->assertArrayHasKey('reasoning', $result);
    }

    /** @test */
    public function task_with_tool_calls_executes_successfully(): void
    {
        $orchestrator = $this->mock(AiHubOrchestratorService::class);

        $orchestrator->shouldReceive('execute')
            ->once()
            ->andReturn(new AiResponse(
                content: '',
                model: 'gemini-2.5-flash',
                provider: 'google_gemini',
                tokensIn: 10,
                tokensOut: 5,
                latencyMs: 100,
                toolCalls: [
                    ['name' => 'search_contacts', 'arguments' => ['query' => 'John']]
                ]
            ));

        $orchestrator->shouldReceive('execute')
            ->once()
            ->andReturn(new AiResponse(
                content: 'I found John in the contacts.',
                model: 'gemini-2.5-flash',
                provider: 'google_gemini',
                tokensIn: 20,
                tokensOut: 10,
                latencyMs: 100,
                finishReason: 'STOP'
            ));

        $agent = $this->createAgent($orchestrator);
        $result = $agent->task('Find contact John');

        $this->assertEquals('I found John in the contacts.', $result);
    }

    /** @test */
    public function task_with_paused_state_returns_mission_paused(): void
    {
        $task = new AgentTask(['is_paused' => true]);
        $task->id = 1;

        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $orchestrator->shouldReceive('execute')->never();

        $agent = $this->createAgent($orchestrator);
        $result = $agent->task('Test task', $task->id);

        $this->assertEquals('MISSION_PAUSED', $result);
    }

    /** @test */
    public function load_pre_flight_intelligence_with_contact_returns_context(): void
    {
        $contact = new Contact(['phone_number' => '+15551234567', 'name' => 'John Doe']);
        $contact->id = 1;

        $conversation = new Conversation(['contact_id' => 1]);
        $conversation->id = 1;
        $conversation->setRelation('contact', $contact);

        $hub = $this->mock(ContactHubService::class);
        $hub->shouldReceive('getAgentContext')
            ->once()
            ->with(1)
            ->andReturn([
                'identity' => ['name' => 'John Doe', 'phone' => '+15551234567'],
                'active_rules' => collect(['Rule 1', 'Rule 2']),
                'relevant_memories' => [
                    ['metadata' => ['content' => 'Memory 1']],
                    ['metadata' => ['content' => 'Memory 2']]
                ],
                'last_notes' => collect(['Note 1']),
            ]);

        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $orchestrator->shouldReceive('execute')->once()->andReturn(
            new AiResponse('Response', 'model', 'provider', 10, 10, 100)
        );

        $agent = $this->createAgent($orchestrator, $hub);
        $result = $agent->chat($conversation, 'Hello');

        $this->assertArrayHasKey('text', $result);
    }

    /** @test */
    public function load_pre_flight_intelligence_exception_returns_empty_string(): void
    {
        $contact = new Contact(['phone_number' => '+15551234567', 'name' => 'Test User']);
        $contact->id = 1;

        $conversation = new Conversation(['contact_id' => 1]);
        $conversation->id = 1;
        $conversation->setRelation('contact', $contact);

        $hub = $this->mock(ContactHubService::class);
        $hub->shouldReceive('getAgentContext')
            ->once()
            ->andThrow(new \Exception('Database error'));

        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $orchestrator->shouldReceive('execute')->once()->andReturn(
            new AiResponse('Response', 'model', 'provider', 10, 10, 100)
        );

        $agent = $this->createAgent($orchestrator, $hub);
        $result = $agent->chat($conversation, 'Hello');

        $this->assertArrayHasKey('text', $result);
    }

    /** @test */
    public function extract_contact_from_prompt_with_valid_phone(): void
    {
        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $agent = $this->createAgent($orchestrator);

        $reflection = new \ReflectionClass($agent);
        $method = $reflection->getMethod('extractContactFromPrompt');
        $method->setAccessible(true);

        $result = $method->invoke($agent, 'Call +15551234567 for details');
        $this->assertNull($result);
    }

    /** @test */
    public function extract_contact_from_prompt_without_phone_returns_null(): void
    {
        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $agent = $this->createAgent($orchestrator);

        $reflection = new \ReflectionClass($agent);
        $method = $reflection->getMethod('extractContactFromPrompt');
        $method->setAccessible(true);

        $result = $method->invoke($agent, 'This is a message without phone numbers');
        $this->assertNull($result);
    }

    /** @test */
    public function execute_tool_call_iteration_loop_up_to_8_iterations(): void
    {
        $orchestrator = $this->mock(AiHubOrchestratorService::class);

        for ($i = 0; $i < 8; $i++) {
            $orchestrator->shouldReceive('execute')
                ->once()
                ->andReturn(new AiResponse(
                    content: '',
                    model: 'gemini-2.5-flash',
                    provider: 'google_gemini',
                    tokensIn: 10,
                    tokensOut: 5,
                    latencyMs: 100,
                    toolCalls: [
                        ['name' => 'test_tool', 'arguments' => ['param' => 'value']]
                    ]
                ));
        }

        $orchestrator->shouldReceive('execute')
            ->once()
            ->andReturn(new AiResponse(
                content: 'Final response',
                model: 'gemini-2.5-flash',
                provider: 'google_gemini',
                tokensIn: 10,
                tokensOut: 10,
                latencyMs: 100,
                finishReason: 'STOP'
            ));

        $agent = $this->createAgent($orchestrator);
        $result = $agent->task('Test task with many tool calls');

        $this->assertEquals('Final response', $result);
    }

    /** @test */
    public function execute_error_response_handling(): void
    {
        $orchestrator = $this->mock(AiHubOrchestratorService::class);
        $orchestrator->shouldReceive('execute')
            ->once()
            ->andReturn(new AiResponse(
                content: '',
                model: 'gemini-2.5-flash',
                provider: 'google_gemini',
                tokensIn: 10,
                tokensOut: 0,
                latencyMs: 100,
                error: 'API rate limit exceeded'
            ));

        $agent = $this->createAgent($orchestrator);
        $result = $agent->task('Test task');

        $this->assertStringContainsString('AI Error', $result);
    }

    /** @test */
    public function calculate_confidence_score_stop_finish_reason(): void
    {
        $agent = $this->createAgent($this->mock(AiHubOrchestratorService::class));
        $reflection = new \ReflectionClass($agent);
        $method = $reflection->getMethod('calculateConfidenceScore');
        $method->setAccessible(true);

        $result = $method->invoke($agent, [
            'finishReason' => 'STOP',
            'safetyRatings' => []
        ]);

        $this->assertEquals(90, $result);
    }

    /** @test */
    public function calculate_confidence_score_recitation(): void
    {
        $agent = $this->createAgent($this->mock(AiHubOrchestratorService::class));
        $reflection = new \ReflectionClass($agent);
        $method = $reflection->getMethod('calculateConfidenceScore');
        $method->setAccessible(true);

        $result = $method->invoke($agent, [
            'finishReason' => 'RECITATION',
            'safetyRatings' => []
        ]);

        $this->assertEquals(65, $result);
    }

    /** @test */
    public function calculate_confidence_score_length(): void
    {
        $agent = $this->createAgent($this->mock(AiHubOrchestratorService::class));
        $reflection = new \ReflectionClass($agent);
        $method = $reflection->getMethod('calculateConfidenceScore');
        $method->setAccessible(true);

        $result = $method->invoke($agent, [
            'finishReason' => 'LENGTH',
            'safetyRatings' => []
        ]);

        $this->assertEquals(75, $result);
    }

    /** @test */
    public function calculate_confidence_score_safety_ratings_impact(): void
    {
        $agent = $this->createAgent($this->mock(AiHubOrchestratorService::class));
        $reflection = new \ReflectionClass($agent);
        $method = $reflection->getMethod('calculateConfidenceScore');
        $method->setAccessible(true);

        $result = $method->invoke($agent, [
            'finishReason' => 'STOP',
            'safetyRatings' => [
                ['probability' => 'HIGH', 'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT']
            ]
        ]);

        $this->assertEquals(85, $result);
    }

    protected function createAgent(
        $orchestrator,
        $hub = null,
        $registry = null,
        $instructionService = null
    ): NexusAgent {
        $promptBuilder = $this->mock(AiPromptBuilder::class);
        $promptBuilder->shouldReceive('buildSystemPrompt')->andReturn('System prompt');

        $toolbox = $this->mock(NexusToolbox::class);
        $toolbox->shouldReceive('call')->andReturn('Tool result');

        $hub = $hub ?? $this->mock(ContactHubService::class);
        $registry = $registry ?? $this->mock(MissionRegistryService::class);
        $instructionService = $instructionService ?? $this->mock(SystemInstructionService::class);
        $instructionService->shouldReceive('getCurrent')->andReturn('System instruction');

        return new NexusAgent(
            $promptBuilder,
            $orchestrator,
            $toolbox,
            $registry,
            $hub,
            $instructionService
        );
    }
}