<?php

namespace App\Ai\Tools;

use App\Models\Contact;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\ContactNote;
use App\Models\ContactRule;
use App\Models\AgentTask;
use App\Services\WhatsAppService;
use App\Services\ContactHubService;
use App\Services\VectorService;
use Illuminate\Support\Facades\Log;

class NexusToolbox
{
    public function __construct(
        protected WhatsAppService $whatsapp,
        protected ContactHubService $hub,
        protected VectorService $vector
    ) {}

    public static function getSpecs(): array
    {
        return [
            [
                'name' => 'search_contact',
                'description' => 'Find a contact by name in the database to get their phone number.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'The name of the person to search for.']
                    ],
                    'required' => ['name']
                ]
            ],
            [
                'name' => 'get_contact_profile',
                'description' => 'Retrieve the full intelligence profile of a contact including rules, notes, and memories.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'contact_id' => ['type' => 'integer', 'description' => 'The internal ID of the contact.']
                    ],
                    'required' => ['contact_id']
                ]
            ],
            [
                'name' => 'send_whatsapp',
                'description' => 'Send a message to a contact via WhatsApp.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'phone' => ['type' => 'string', 'description' => 'The phone number or LID of the contact.'],
                        'message' => ['type' => 'string', 'description' => 'The content of the message.']
                    ],
                    'required' => ['phone', 'message']
                ]
            ],
            [
                'name' => 'search_memories',
                'description' => 'Perform a broad semantic search across all neural memories in the vector database.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'The topic or question to search for.']
                    ],
                    'required' => ['query']
                ]
            ],
            [
                'name' => 'set_engagement_mode',
                'description' => "Update a contact's engagement mode (auto, copilot, or manual).",
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'contact_id' => ['type' => 'integer', 'description' => 'The ID of the contact.'],
                        'mode' => ['type' => 'string', 'enum' => ['auto', 'copilot', 'manual'], 'description' => 'The new engagement mode.']
                    ],
                    'required' => ['contact_id', 'mode']
                ]
            ],
            [
                'name' => 'cross_reference_missions',
                'description' => 'Find other agent tasks related to a specific topic or contact.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'The topic to reference.']
                    ],
                    'required' => ['query']
                ]
            ],
            [
                'name' => 'contact_hub_query',
                'description' => 'Retrieve specific intelligence from the contact hub (e.g., only rules, only memories, or only notes).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'contact_id' => ['type' => 'integer'],
                        'type' => ['type' => 'string', 'enum' => ['rules', 'notes', 'memories', 'info', 'tasks']]
                    ],
                    'required' => ['contact_id', 'type']
                ]
            ],
            [
                'name' => 'contact_hub_update',
                'description' => 'Update a specific attribute of a contact (e.g., email, social handle, preference).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'contact_id' => ['type' => 'integer'],
                        'key' => ['type' => 'string', 'description' => 'The attribute key (e.g., email, whatsapp_id, preferences)'],
                        'value' => ['type' => 'string']
                    ],
                    'required' => ['contact_id', 'key', 'value']
                ]
            ],
            [
                'name' => 'contact_hub_memorize',
                'description' => 'Explicitly save a new fact or context about a contact to the neural memory (Vector DB).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'contact_id' => ['type' => 'integer'],
                        'fact' => ['type' => 'string', 'description' => 'The fact to memorize.']
                    ],
                    'required' => ['contact_id', 'fact']
                ]
            ]
        ];
    }

    public function call(string $name, array $args)
    {
        Log::info("NexusToolbox: Calling {$name}", $args);

        return match ($name) {
            'search_contact'           => $this->searchContact($args['name']),
            'get_contact_profile'      => $this->getProfile($args['contact_id']),
            'send_whatsapp'            => $this->sendWhatsApp($args['phone'], $args['message']),
            'search_memories'          => $this->searchMemories($args['query']),
            'set_engagement_mode'      => $this->setEngagementMode($args['contact_id'], $args['mode']),
            'cross_reference_missions' => $this->crossRefMissions($args['query']),
            'contact_hub_query'        => $this->hubQuery($args['contact_id'], $args['type']),
            'contact_hub_update'       => $this->hubUpdate($args['contact_id'], $args['key'], $args['value']),
            'contact_hub_memorize'     => $this->hubMemorize($args['contact_id'], $args['fact']),
            default                    => "Tool not found: {$name}"
        };
    }

    protected function searchContact(string $name)
    {
        $contacts = Contact::where('name', 'like', "%{$name}%")
            ->orWhere('phone_number', 'like', "%{$name}%")
            ->get(['id', 'name', 'phone_number', 'engagement_mode']);

        return $contacts->isEmpty() ? "No contacts found for '{$name}'." : $contacts->toArray();
    }

    protected function getProfile(int $contactId)
    {
        $profile = $this->hub->getCompleteProfile($contactId);
        return [
            'identity' => $profile['info']->only(['id', 'name', 'phone_number', 'engagement_mode', 'sensitivity_level', 'email', 'social_handles', 'preferences']),
            'rules'    => $profile['rules']->pluck('rule_content')->toArray(),
            'notes'    => $profile['notes']->pluck('note_body')->toArray(),
            'memories' => collect($profile['memories'])->pluck('metadata.content')->toArray(),
        ];
    }

    protected function sendWhatsApp(string $phone, string $message)
    {
        $result = $this->whatsapp->sendMessage($phone, $message);
        return $result ? "Message sent successfully to {$phone}." : "Failed to send message to {$phone}.";
    }

    protected function searchMemories(string $query)
    {
        $vector = $this->vector->getEmbedding($query);
        $results = $this->vector->search($vector, 8);
        
        return collect($results['matches'] ?? [])->map(function($m) {
            return [
                'content' => $m['metadata']['content'] ?? 'N/A',
                'context' => $m['metadata']['context_type'] ?? 'General',
                'relevance' => round($m['score'] * 100, 1) . '%'
            ];
        })->toArray();
    }

    protected function setEngagementMode(int $contactId, string $mode)
    {
        Contact::where('id', $contactId)->update(['engagement_mode' => $mode]);
        return "Engagement mode for contact #{$contactId} successfully updated to {$mode}.";
    }

    protected function crossRefMissions(string $query)
    {
        $tasks = AgentTask::where('title', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->latest()
            ->take(5)
            ->get(['id', 'title', 'status', 'completed_at']);

        return $tasks->isEmpty() ? "No related missions found for '{$query}'." : $tasks->toArray();
    }

    protected function hubQuery(int $contactId, string $type)
    {
        return match ($type) {
            'rules'    => $this->hub->getRules($contactId)->pluck('rule_content')->toArray(),
            'notes'    => $this->hub->getNotes($contactId)->pluck('note_body')->toArray(),
            'memories' => collect($this->hub->getMemories($contactId))->pluck('metadata.content')->toArray(),
            'info'     => $this->hub->getBasicInfo($contactId)->toArray(),
            'tasks'    => $this->hub->getRelatedTasks($contactId)->toArray(),
            default    => "Invalid query type: {$type}"
        };
    }

    protected function hubUpdate(int $contactId, string $key, string $value)
    {
        $this->hub->updateAttribute($contactId, $key, $value);
        return "Attribute '{$key}' for contact #{$contactId} updated to '{$value}'.";
    }

    protected function hubMemorize(int $contactId, string $fact)
    {
        $this->hub->upsertMemory($contactId, $fact, ['source' => 'agent_tool']);
        return "Fact successfully memorized for contact #{$contactId}.";
    }
}
