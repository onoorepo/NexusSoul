<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactRule;
use App\Models\ContactNote;
use App\Actions\Contacts\UpdateContactAttribute;
use App\Actions\Contacts\UpsertMemory;
use App\Actions\Contacts\FetchCompleteProfile;
use App\Actions\Contacts\RetrieveMemories;
use App\Actions\Contacts\SyncTags;
use App\Actions\Contacts\ForgetMemory;
use App\Actions\Contacts\ToggleRule;
use App\Actions\Contacts\UpdateRulePriority;
use Illuminate\Support\Collection;
use App\Services\VectorService;

class ContactHubService
{
    public function __construct(
        protected UpdateContactAttribute $updateAttr,
        protected UpsertMemory $upsertMem,
        protected FetchCompleteProfile $fetchProfile,
        protected RetrieveMemories $retrieveMem,
        protected SyncTags $syncTagsAction,
        protected ForgetMemory $forgetMem,
        protected ToggleRule $toggleRuleAction,
        protected UpdateRulePriority $updatePriorityAction,
        protected VectorService $vector
    ) {}

    // --- ORCHESTRATION METHODS ---

    public function getCompleteProfile(int $id): array
    {
        return $this->fetchProfile->execute($id);
    }

    public function getAgentContext(int $id, ?string $query = null): array
    {
        $contact = Contact::findOrFail($id);
        
        return [
            'identity' => [
                'name' => $contact->name,
                'phone' => $contact->phone_number,
                'traits' => $contact->character_traits,
                'preferences' => $contact->preferences
            ],
            'relevant_memories' => $this->getMemories($id, $query, 5),
            'active_rules' => $contact->rules()->where('is_active', true)->pluck('rule_content'),
            'last_notes' => $contact->notes()->latest()->take(3)->pluck('note_body'),
        ];
    }

    // --- ATOMIC DELEGATION ---

    public function getBasicInfo(int $id): Contact
    {
        return Contact::findOrFail($id);
    }

    public function getMemories(int $id, ?string $query = null, int $limit = 10): array
    {
        return $this->retrieveMem->execute($id, $query, $limit);
    }

    public function getRules(int $id): Collection
    {
        return ContactRule::where('contact_id', $id)->orderBy('priority', 'desc')->get();
    }

    public function getNotes(int $id): Collection
    {
        return ContactNote::where('contact_id', $id)->latest()->get();
    }

    public function updateAttribute(int $id, string $key, mixed $value): Contact
    {
        return $this->updateAttr->execute($id, $key, $value);
    }

    public function upsertMemory(int $id, string $text, array $metadata = []): bool
    {
        return $this->upsertMem->execute($id, $text, $metadata);
    }

    public function appendRule(int $id, string $content, int $priority = 0): ContactRule
    {
        return ContactRule::create([
            'contact_id'   => $id,
            'rule_content' => $content,
            'priority'     => $priority,
            'is_active'    => true
        ]);
    }

    public function appendNote(int $id, string $body): ContactNote
    {
        return ContactNote::create([
            'contact_id' => $id,
            'note_body'  => $body
        ]);
    }

    public function syncTags(int $id, array $tags): void
    {
        $this->syncTagsAction->execute($id, $tags);
    }

    public function addTag(int $id, string $name, string $color = '#58a6ff'): void
    {
        $this->syncTagsAction->addTag($id, $name, $color);
    }

    public function forgetMemory(string $memoryId): bool
    {
        return $this->forgetMem->execute($memoryId);
    }

    public function toggleRule(int $ruleId): ContactRule
    {
        return $this->toggleRuleAction->execute($ruleId);
    }

    public function updateRulePriority(int $ruleId, int $priority): ContactRule
    {
        return $this->updatePriorityAction->execute($ruleId, $priority);
    }
}
