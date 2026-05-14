<?php

namespace App\Jobs;

use App\Models\MemoryEmbeddingSync;
use App\Services\VectorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class SyncToVectorDB implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected string $entityType,
        protected int $entityId,
        protected string $content,
        protected array $metadata = []
    ) {}

    public function handle(VectorService $vectorService): void
    {
        // 1. Generate the vector
        $vector = $vectorService->getEmbedding($this->content);

        if (empty($vector)) return;

        // 2. Prepare unique ID for Pinecone
        $vectorId = (string) Str::uuid();

        // 3. Upsert to Pinecone
        $response = $vectorService->upsert($vectorId, $vector, array_merge($this->metadata, [
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId
        ]));

        if ($response) {
            // 4. Save reference in MySQL for future updates/deletes
            MemoryEmbeddingSync::create([
                'entity_type' => $this->entityType,
                'entity_id' => $this->entityId,
                'pinecone_vector_id' => $vectorId,
                'raw_content' => $this->content,
            ]);
        }
    }
}
