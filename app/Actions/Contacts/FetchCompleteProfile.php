<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Models\AgentTask;
use Illuminate\Support\Collection;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FetchCompleteProfile
{
    public function __construct(protected RetrieveMemories $retrieveMem) {}

    /**
     * Aggregates all contact data into a unified profile object.
     */
    public function execute(int $contactId): array
    {
        try {
            // return Cache::remember("contact_profile_{$contactId}", 60, function () use ($contactId) {
                $contact = Contact::with(['rules', 'notes', 'customFields', 'tags'])->findOrFail($contactId);

                // Atomic parts aggregated
                return [
                    'info'     => $contact,
                    'memories' => $this->retrieveMem->execute($contactId),
                    'rules'    => $contact->getRelationValue('rules') ?? collect(),
                    'notes'    => $contact->getRelationValue('notes') ?? collect(),
                    'fields'   => $contact->getRelationValue('customFields') ?? collect(),
                    'tags'     => $contact->getRelationValue('tags') ?? collect(),
                    'tasks'    => $this->getRelatedTasks($contact),
                ];
            // });
        } catch (\Exception $e) {
            Log::error("Failed to fetch complete profile for #{$contactId}: " . $e->getMessage());
            
            // Return raw data without caching on failure
            $contact = Contact::find($contactId) ?? new Contact();
            return [
                'info'     => $contact,
                'memories' => [],
                'rules'    => $contact->exists ? $contact->getRelationValue('rules') ?? collect() : collect(),
                'notes'    => $contact->exists ? $contact->getRelationValue('notes') ?? collect() : collect(),
                'fields'   => $contact->exists ? $contact->getRelationValue('customFields') ?? collect() : collect(),
                'tags'     => $contact->exists ? $contact->getRelationValue('tags') ?? collect() : collect(),
                'tasks'    => $this->getRelatedTasks($contact),
            ];
        }
    }

    protected function getRelatedTasks(Contact $contact): Collection
    {
        return AgentTask::where('description', 'like', "%{$contact->phone_number}%")
            ->orWhere('description', 'like', "%{$contact->name}%")
            ->latest()
            ->take(10)
            ->get();
    }
}
