<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Probots\Pinecone\Client as PineconeClient;
use App\Services\AiHubOrchestratorService;

class VectorService
{
    protected $pinecone;
    protected string $indexName;
    protected AiHubOrchestratorService $orchestrator;

    public function __construct(AiHubOrchestratorService $orchestrator)
    {
        $this->orchestrator = $orchestrator;
        $this->indexName = config('services.pinecone.index') ?? 'nexussoul-memory';
        $this->pinecone = new PineconeClient(
            config('services.pinecone.key'),
            config('services.pinecone.environment') ?? 'us-east-1-aws'
        );
    }

    public function getEmbedding(string $text): array
    {
        return $this->orchestrator->getEmbedding($text);
    }

    public function upsert(string $id, array $vector, array $metadata = [])
    {
        try {
            return $this->pinecone->index($this->indexName)->vectors()->upsert([
                'id' => $id, 'values' => $vector, 'metadata' => $metadata
            ]);
        } catch (\Exception $e) {
            Log::error("Pinecone Error: " . $e->getMessage());
            return false;
        }
    }

    public function search(array $vector, int $limit = 5, array $filter = [])
    {
        try {
            return $this->pinecone->index($this->indexName)->vectors()->query(
                vector: $vector, topK: $limit, filter: $filter, includeMetadata: true
            );
        } catch (\Exception $e) {
            Log::error("Pinecone Search Error: " . $e->getMessage());
            return ['matches' => []];
        }
    }

    public function delete(array $ids)
    {
        try {
            return $this->pinecone->index($this->indexName)->vectors()->delete(ids: $ids);
        } catch (\Exception $e) {
            Log::error("Pinecone Delete Error: " . $e->getMessage());
            return false;
        }
    }
}
