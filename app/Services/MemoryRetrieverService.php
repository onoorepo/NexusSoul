<?php

namespace App\Services;

use App\Services\VectorService;
use Illuminate\Support\Facades\Log;

class MemoryRetrieverService
{
    public function __construct(protected VectorService $vectorService) {}

    /**
     * Get relevant context from Pinecone based on the user's message
     */
    public function getContext(string $query, ?int $contactId = null): string
    {
        // 1. Convert query to vector
        $vector = $this->vectorService->getEmbedding($query);

        if (empty($vector)) {
            return "";
        }

        // 2. Search Pinecone for similar rules or notes
        // We can filter by contact_id if needed, or search global rules
        $results = $this->vectorService->search($vector, limit: 3);

        if (!$results || !isset($results['matches'])) {
            return "";
        }

        $contextString = "Relevant context from memory:\n";
        foreach ($results['matches'] as $match) {
            $contextString .= "- " . ($match['metadata']['content'] ?? '') . "\n";
        }

        return $contextString;
    }
}
