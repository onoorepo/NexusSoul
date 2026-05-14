<?php

namespace App\Actions\Contacts;

use App\Services\VectorService;
use App\Models\Contact;


class RetrieveMemories
{
    public function __construct(protected VectorService $vector) {}

    /**
     * Retrieve relevant semantic memories for a contact.
     */
    public function execute(int $contactId, ?string $query = null, int $limit = 10): array
    {
        $contact = Contact::findOrFail($contactId);
        $searchTerm = $query ?? ($contact->name ?? $contact->phone_number);
        
        $results = $this->vector->search(
            vector: $this->vector->getEmbedding($searchTerm),
            limit: $limit,
            filter: ['contact_id' => $contactId]
        );

        return $results['matches'] ?? [];
    }
}
