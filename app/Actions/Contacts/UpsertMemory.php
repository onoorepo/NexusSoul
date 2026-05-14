<?php

namespace App\Actions\Contacts;

use App\Services\VectorService;
use App\Models\Contact;
use Illuminate\Support\Facades\Log;

class UpsertMemory
{
    public function __construct(protected VectorService $vector) {}

    /**
     * Store or update a semantic memory in the vector database.
     */
    public function execute(int $contactId, string $text, array $metadata = []): bool
    {
        try {
            $embedding = $this->vector->getEmbedding($text);
            $vectorId = "contact_{$contactId}_" . uniqid();
            
            $fullMetadata = array_merge($metadata, [
                'contact_id' => $contactId,
                'content'    => $text,
                'timestamp'  => now()->toIso8601String(),
                'type'       => 'semantic_memory'
            ]);

            $success = (bool) $this->vector->upsert($vectorId, $embedding, $fullMetadata);

            if ($success) {
                Log::info("Memory stored for contact #{$contactId}");
            }

            return $success;
        } catch (\Exception $e) {
            Log::error("Failed to store memory: " . $e->getMessage());
            return false;
        }
    }
}
