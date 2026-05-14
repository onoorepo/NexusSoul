<?php

namespace App\Services;

use App\Models\Conversation;
use App\Services\SystemInstructionService;

class AiPromptBuilder
{
    protected VectorService $vectorService;
    protected SystemInstructionService $instructionService;

    public function __construct(VectorService $vectorService, SystemInstructionService $instructionService)
    {
        $this->vectorService = $vectorService;
        $this->instructionService = $instructionService;
    }

    /**
     * Build the dynamic system prompt with Pinecone context
     */
    public function buildSystemPrompt(Conversation $conversation, string $incomingMessage): string
    {
        $contact = $conversation->contact;

        // 1. Get base persona template from config + custom override
        $personaKey = \Illuminate\Support\Facades\Cache::get('settings.ai_persona', 'nexus_soul');
        $personas = config('services.ai.personas', []);
        $basePersona = $personas[$personaKey] ?? $personas['nexus_soul'] ?? 'You are NexusSoul.';
        
        // Append any custom system prompt from Redis-backed system instruction cache
        $customPrompt = $this->instructionService->getCurrent();
        $systemPrompt = trim($basePersona . "\n\n" . $customPrompt);

        // 2. Generate embedding for the incoming message to search memory
        $messageVector = $this->vectorService->getEmbedding($incomingMessage);

        $memoryContext = "No prior memory found.";

        // 3. Search Pinecone for relevant context if vector exists
        if (!empty($messageVector)) {
            $filter = [
                '$or' => [['contact_id' => $contact->id],
                    ['entity_type' => 'global_rule']
                ]
            ];

            $results = $this->vectorService->search($messageVector, 3, $filter);

            if ($results && count($results['matches'] ?? []) > 0) {
                $memoryContext = "";
                foreach ($results['matches'] as $match) {
                    $metadata = $match['metadata'] ?? [];
                    $content = $metadata['content'] ?? '';
                    $memoryContext .= "- " . $content . "\n";
                }
            }
        }

        // 4. Construct the final System Prompt
        $prompt = $systemPrompt . "\n\n";
        $prompt .= "Current Contact: {$contact->name} (Phone: {$contact->phone_number}).\n\n";

        $prompt .= "--- RELEVANT MEMORY & RULES ---\n";
        $prompt .= $memoryContext . "\n";
        $prompt .= "-------------------------------\n\n";

        $prompt .= "Act accordingly based on the system mode and handle the user's message professionally.";

        return $prompt;
    }
}
