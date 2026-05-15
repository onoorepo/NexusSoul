<?php

namespace App\Ai\Agents;

use App\Services\AiPromptBuilder;
use App\Services\AiHubOrchestratorService;
use App\Ai\Tools\NexusToolbox;
use App\Services\MissionRegistryService;
use App\Services\ContactHubService;
use App\Services\SystemInstructionService;
use App\Models\Conversation;
use App\Models\Contact;
use App\Models\AgentTask;
use App\Models\AgentTaskStep;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NexusAgent
{
    protected AiPromptBuilder $promptBuilder;
    protected AiHubOrchestratorService $orchestrator;
    protected NexusToolbox $toolbox;
    protected MissionRegistryService $registry;
    protected ContactHubService $hub;
    protected SystemInstructionService $instructionService;

    public function __construct(
        AiPromptBuilder $promptBuilder,
        AiHubOrchestratorService $orchestrator,
        NexusToolbox $toolbox,
        MissionRegistryService $registry,
        ContactHubService $hub,
        SystemInstructionService $instructionService
    ) {
        $this->promptBuilder = $promptBuilder;
        $this->orchestrator = $orchestrator;
        $this->toolbox = $toolbox;
        $this->registry = $registry;
        $this->hub = $hub;
        $this->instructionService = $instructionService;
    }

    /**
     * Chat mode for Nexus Web. Returns array with text and reasoning trace.
     */
    public function chat(Conversation $conversation, string $userInput): array
    {
        $contact = $conversation->contact;
        $intelContext = $this->loadPreFlightIntelligence($contact);

        $systemPrompt = $this->promptBuilder->buildSystemPrompt($conversation, $userInput);
        
        $reasoningLogs = [];
        $onStep = function($num, $status, $result) use (&$reasoningLogs) {
            $reasoningLogs[] = "STEP #{$num} | {$status} | {$result}";
        };

         $result = $this->execute($intelContext . "\n\n" . $systemPrompt . "\n\nUser says: " . $userInput, true, $onStep);
         
         return [
             'text' => $result,
             'reasoning' => implode("\n", $reasoningLogs)
         ];
     }

     /**
      * Autonomous task execution
      */
     public function task(string $prompt, ?int $taskId = null, array $history = [], ?callable $onStep = null): string
     {
         $basePrompt = $this->instructionService->getCurrent();
         
         $contact = $this->extractContactFromPrompt($prompt);
         $intelContext = $this->loadPreFlightIntelligence($contact, $taskId);
         
         $instructions = "\n\nCRITICAL MISSION: " . $prompt . "\nUse your tools to find contacts or send messages if needed.";
         
          return $this->execute($intelContext . "\n\n" . $basePrompt . $instructions, true, $onStep, $taskId, $history)['text'];
      }

     protected function loadPreFlightIntelligence(?Contact $contact, ?int $taskId = null): string
     {
         if (!$contact) return "";
 
         if ($taskId) {
             $this->registry->log($taskId, 'SYSTEM', "PRE-FLIGHT: Aggregating intelligence from Hub for contact [{$contact->name}].");
         }
 
         try {
             $ctx = $this->hub->getAgentContext($contact->id);
             $context = "### CONTACT_INTELLIGENCE_PROFILE (ID: {$contact->id})\n";
             $context .= "ENTITY: {$ctx['identity']['name']} | PHONE: {$ctx['identity']['phone']}\n";
             
             if ($ctx['active_rules']->isNotEmpty()) {
                 $context .= "BEHAVIORAL_RULES: " . $ctx['active_rules']->implode("; ") . "\n";
             }
             if (!empty($ctx['relevant_memories'])) {
                 $context .= "NEURAL_MEMORIES: " . collect($ctx['relevant_memories'])->pluck('metadata.content')->implode("; ") . "\n";
             }
             if ($ctx['last_notes']->isNotEmpty()) {
                 $context .= "ADMIN_NOTES: " . $ctx['last_notes']->implode("; ") . "\n";
             }
             $context .= "### END_PROFILE\n\n";
             return $context;
         } catch (\Exception $e) {
             Log::error("NexusAgent Pre-Flight Intelligence Error: " . $e->getMessage());
             return "";
         }
     }

     protected function extractContactFromPrompt(string $prompt): ?Contact
     {
         if (preg_match('/(\+?[0-9]{10,15})/', $prompt, $matches)) {
             return Contact::where('phone_number', 'like', "%{$matches[1]}%")->first();
         }
         return null;
     }

    protected function execute(
        string $prompt,
        bool $useTools = false,
        ?callable $onStep = null,
        ?int $taskId = null,
        array $history = []
    ): array {
        // Convert history (Gemini contents) to message array for orchestrator
        $messages = $this->convertHistoryToMessages($history);
        // Append current prompt as new user message
        $messages[] = ['role' => 'user', 'content' => $prompt];

        // Options
        $options = [
            'temperature' => 0.7,
            'max_tokens' => 4096,
        ];
        if ($useTools) {
            $options['tools'] = [['function_declarations' => NexusToolbox::getSpecs()]];
            $options['tool_choice'] = 'auto';
        }

        $stepNumber = count($history) > 0 ? (int)(count($history) / 2) + 1 : 1;
        $confidenceScore = 95;

        for ($i = 0; $i < 8; $i++) {
            if ($taskId) {
                $task = AgentTask::find($taskId);
                if ($task && $task->is_paused) {
                    return ['text' => 'MISSION_PAUSED', 'retries' => 0, 'confidence' => $confidenceScore];
                }
            }

            $response = $this->orchestrator->execute($messages, null, null, null, $options, $taskId ? (string)$taskId : null);

            if ($response->error) {
                return ['text' => 'AI Error: ' . $response->error, 'retries' => 0, 'confidence' => $confidenceScore];
            }

            if ($response->finishReason) {
                $confidenceScore = $this->calculateConfidenceScore([
                    'finishReason' => $response->finishReason,
                    'safetyRatings' => $response->safetyRatings,
                ]);
            }

            // Check for tool calls
            if (!empty($response->toolCalls)) {
                foreach ($response->toolCalls as $toolCall) {
                    $fnName = $toolCall['name'];
                    $args = $toolCall['arguments'];
                    if ($onStep) $onStep($stepNumber, 'CALLING_TOOL', "Executing: {$fnName}");
                    if ($taskId) {
                        AgentTaskStep::create([
                            'task_id' => $taskId,
                            'step_number' => $stepNumber,
                            'type' => 'TOOL_CALL',
                            'content' => $toolCall,
                        ]);
                    }

                    $toolResult = $this->toolbox->call($fnName, $args);
                    if ($onStep) $onStep($stepNumber, 'TOOL_RESULT', "Data processed.");

                    // Append assistant function call message
                    $messages[] = [
                        'role' => 'assistant',
                        'content' => '',
                        'function_call' => [
                            'name' => $fnName,
                            'arguments' => is_array($args) ? json_encode($args) : $args,
                        ],
                    ];
                    // Append function response
                    $messages[] = [
                        'role' => 'function',
                        'name' => $fnName,
                        'content' => $toolResult,
                    ];

                    if ($taskId) {
                        AgentTaskStep::create([
                            'task_id' => $taskId,
                            'step_number' => $stepNumber,
                            'type' => 'TOOL_RESULT',
                            'content' => ['function_response' => $toolResult],
                        ]);
                    }
                    $stepNumber++;
                }
                continue;
            }

            // No tool calls: final response
            return [
                'text' => $response->content,
                'retries' => 0,
                'confidence' => $confidenceScore,
            ];
        }

        return ['text' => 'Iteration limit reached.', 'retries' => 0, 'confidence' => $confidenceScore];
    }

    /**
     * Convert Gemini contents history to standard message array.
     *
     * @param array $history
     * @return array
     */
    private function convertHistoryToMessages(array $history): array
    {
        $messages = [];
        foreach ($history as $item) {
            $role = $item['role'] ?? 'user';
            $parts = $item['parts'] ?? [];

            $textContent = '';
            $functionCall = null;
            $functionName = null;
            $functionResponse = null;

            foreach ($parts as $part) {
                if (isset($part['text'])) {
                    $textContent .= $part['text'];
                }
                if (isset($part['functionCall'])) {
                    $functionCall = $part['functionCall'];
                }
                if (isset($part['functionResponse'])) {
                    $functionName = $part['functionResponse']['name'] ?? null;
                    $functionResponse = $part['functionResponse']['response']['content'] ?? '';
                }
            }

            if ($role === 'model') {
                if ($functionCall) {
                    $messages[] = [
                        'role' => 'assistant',
                        'content' => $textContent,
                        'function_call' => [
                            'name' => $functionCall['name'],
                            'arguments' => is_array($functionCall['args'] ?? null) ? json_encode($functionCall['args']) : ($functionCall['args'] ?? '{}'),
                        ],
                    ];
                } else {
                    $messages[] = [
                        'role' => 'assistant',
                        'content' => $textContent,
                    ];
                }
            } elseif ($role === 'user') {
                if ($functionResponse !== null) {
                    $messages[] = [
                        'role' => 'function',
                        'name' => $functionName,
                        'content' => $functionResponse,
                    ];
                } else {
                    $messages[] = [
                        'role' => 'user',
                        'content' => $textContent,
                    ];
                }
            }
        }
        return $messages;
    }

    /**
     * Calculate confidence score based on Gemini response metadata
     */
    protected function calculateConfidenceScore(array $result): int
    {
        // Base confidence
        $confidence = 80;
        
        // Adjust based on finish reason
        $finishReason = $result['finishReason'] ?? null;
        if ($finishReason === 'STOP') {
            $confidence += 10; // Natural completion
        } elseif ($finishReason === 'RECITATION') {
            $confidence -= 15; // Verbatim web copy
        } elseif ($finishReason === 'LENGTH') {
            $confidence -= 5; // Truncated
        }
        
        // Adjust based on safety ratings (if available)
        $safetyRatings = $result['safetyRatings'] ?? [];
        if (!empty($safetyRatings)) {
            // If any safety rating is concerning, reduce confidence
            foreach ($safetyRatings as $rating) {
                if (isset($rating['probability']) && in_array($rating['probability'], ['HIGH', 'MEDIUM'])) {
                    $confidence -= 5;
                    break;
                }
            }
        }
        
        return max(0, min(100, $confidence));
    }
}