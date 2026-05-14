# 🧠 Vector Embeddings Strategy: Pinecone Integration

## 1. Overview
The **Vector Embeddings Strategy** manages semantic memory and knowledge retrieval in NexusSoul. Pinecone provides fast, scalable vector search to enable context-aware AI interactions.

---

## 2. Pinecone Index Architecture

### 2.1 Index Configuration
```
Index Name:      nexussoul-memory
Metric:          cosine (ideal for semantic similarity)
Dimensions:      768 (text-embedding-004 model)
Podtype:         starter (or s1 for scale)
Cloud:           AWS / GCP (region-based)
Namespace:       (not used - metadata filtering instead)
```

### 2.2 Metadata Schema
Every vector includes metadata for precise filtering:

```json
{
  "id": "vector_12345",
  "values": [0.123, 0.456, ...],  // 768 dimensions
  "metadata": {
    "entity_type": "contact_fact",        // Type of knowledge
    "contact_id": 123,                     // Related contact
    "source": "ai_conversation",           // Where data came from
    "created_at": 1715500800,              // Unix timestamp
    "priority": 1.0,                       // Importance weight
    "decay_score": 0.95,                   // Age-based relevance
    "category": "communication_preference" // Optional grouping
  }
}
```

---

## 3. Embedding Model

### 3.1 Model Selection: text-embedding-004
```
Provider:     Google
Model:        text-embedding-004
Dimensions:   768
Input Limit:  3,072 tokens (~2,000 words)
Cost:         Low (cheaper than LLM calls)
Speed:        ~50ms for typical inputs
Quality:      High semantic understanding
```

### 3.2 Embedding Service
```php
class VectorEmbeddingService
{
    public function embed(string $text): array
    {
        // Truncate to 3,072 tokens max
        $text = $this->truncateToTokenLimit($text, 3072);

        // Call Google's embedding API
        $response = Http::post('https://generativelanguage.googleapis.com/v1beta/models/text-embedding-004:embedContent', [
            'model' => 'models/text-embedding-004',
            'content' => ['parts' => [['text' => $text]]],
        ]);

        $embedding = $response->json()['embedding']['values'];

        return [
            'vector' => $embedding,
            'dimensions' => count($embedding),
            'model' => 'text-embedding-004',
            'timestamp' => now(),
        ];
    }

    private function truncateToTokenLimit(string $text, int $maxTokens): string
    {
        // Rough estimate: 1 token ≈ 4 characters
        $maxChars = $maxTokens * 4;
        return substr($text, 0, $maxChars);
    }
}
```

---

## 4. Data Types & Upsert Strategies

### 4.1 Entity Types
| Entity Type | Content | Refresh Frequency |
| :--- | :--- | :--- |
| `contact_fact` | Contact info, preferences, rules | On profile update |
| `conversation_summary` | Summarized past conversations | Daily batch |
| `entity_reference` | Extracted people, places, companies | Per conversation |
| `global_rule` | System-wide guidelines | On config change |
| `memory_decay` | Flagged for eventual cleanup | Periodic review |

### 4.2 Upsert Strategies

#### Strategy 1: Instant Upsert (On-Demand)
Triggered immediately when data changes.

```php
class SyncContactToVectorOnUpdate implements ShouldQueue
{
    public function handle(ContactProfileUpdated $event)
    {
        $contact = $event->contact;

        // Build vector content
        $content = $this->buildContactFactContent($contact);

        // Embed
        $embedding = app(VectorEmbeddingService::class)->embed($content);

        // Upsert to Pinecone
        app(PineconeService::class)->upsert(
            id: "contact_fact_{$contact->id}",
            values: $embedding['vector'],
            metadata: [
                'entity_type' => 'contact_fact',
                'contact_id' => $contact->id,
                'source' => 'profile_update',
                'created_at' => now()->timestamp,
            ]
        );

        // Track sync status
        MemoryEmbeddingSync::updateOrCreate(
            ['entity_type' => 'contact_fact', 'entity_id' => $contact->id],
            [
                'pinecone_vector_id' => "contact_fact_{$contact->id}",
                'raw_content' => $content,
                'last_synced_at' => now(),
            ]
        );
    }

    private function buildContactFactContent(Contact $contact): string
    {
        $parts = [];

        $parts[] = "Contact: {$contact->name}";
        $parts[] = "Phone: {$contact->phone_number}";

        if (!empty($contact->preferences)) {
            $parts[] = "Preferences: " . json_encode($contact->preferences);
        }

        if ($contact->rules()->count() > 0) {
            $rules = $contact->rules()
                ->pluck('rule_content')
                ->implode('. ');
            $parts[] = "Rules: {$rules}";
        }

        return implode("\n", $parts);
    }
}

// Triggered by event
event(new ContactProfileUpdated($contact, 'profile_updated'));
```

#### Strategy 2: Batched Sync (Nightly)
Summarize completed conversations and sync as batch.

```php
class SyncCompletedConversationsToVector extends Command
{
    protected $signature = 'vector:sync-conversations {--date=}';

    public function handle()
    {
        $date = $this->option('date') ?? now()->subDay()->format('Y-m-d');

        // Get completed conversations from yesterday
        $conversations = Conversation::where('status', 'archived')
            ->whereDate('last_message_at', $date)
            ->get();

        foreach ($conversations as $conversation) {
            $this->syncConversation($conversation);
        }

        $this->info("Synced {$conversations->count()} conversations");
    }

    private function syncConversation(Conversation $conversation)
    {
        // Summarize conversation via AI
        $messages = $conversation->messages()
            ->select('body', 'sender_type')
            ->limit(50)  // Last 50 messages
            ->get();

        $summary = app(GeminiService::class)->summarizeConversation(
            messages: $messages,
            context: "Contact: {$conversation->contact->name}"
        );

        // Embed summary
        $embedding = app(VectorEmbeddingService::class)->embed($summary);

        // Upsert
        app(PineconeService::class)->upsert(
            id: "conversation_{$conversation->id}",
            values: $embedding['vector'],
            metadata: [
                'entity_type' => 'conversation_summary',
                'contact_id' => $conversation->contact_id,
                'conversation_id' => $conversation->id,
                'source' => 'batch_sync',
                'created_at' => now()->timestamp,
            ]
        );

        // Track
        MemoryEmbeddingSync::create([
            'entity_type' => 'conversation_summary',
            'entity_id' => $conversation->id,
            'pinecone_vector_id' => "conversation_{$conversation->id}",
            'raw_content' => $summary,
            'last_synced_at' => now(),
        ]);
    }
}

// Schedule nightly
protected function schedule(Schedule $schedule)
{
    $schedule->command('vector:sync-conversations')->dailyAt('02:00');
}
```

#### Strategy 3: Entity Extraction
Extract named entities during conversations.

```php
class ExtractEntitiesFromMessage implements ShouldQueue
{
    public function handle(Message $message)
    {
        // Ask AI to extract entities
        $entities = app(GeminiService::class)->extractEntities(
            text: $message->body,
            categories: ['person', 'organization', 'location', 'product']
        );

        foreach ($entities as $entity) {
            $content = "{$entity['category']}: {$entity['text']}\nContext: {$message->body}";

            // Embed
            $embedding = app(VectorEmbeddingService::class)->embed($content);

            // Upsert
            app(PineconeService::class)->upsert(
                id: "entity_{$message->id}_{$entity['text']}",
                values: $embedding['vector'],
                metadata: [
                    'entity_type' => 'entity_reference',
                    'contact_id' => $message->conversation->contact_id,
                    'entity_name' => $entity['text'],
                    'entity_category' => $entity['category'],
                    'source' => 'entity_extraction',
                    'message_id' => $message->id,
                ]
            );
        }
    }
}
```

---

## 5. Retrieval Logic

### 5.1 Similarity Search
```php
class VectorRetrievalService
{
    public function searchRelevantContext(
        Contact $contact,
        string $query,
        int $topK = 5
    ): array {
        // 1. Embed the query
        $queryEmbedding = app(VectorEmbeddingService::class)->embed($query);

        // 2. Search Pinecone
        $results = app(PineconeService::class)->query(
            vector: $queryEmbedding['vector'],
            topK: $topK,
            includeMetadata: true,
            filter: [
                'contact_id' => $contact->id,  // Only this contact's vectors
            ]
        );

        // 3. Format results
        return array_map(function ($result) {
            return [
                'score' => $result['score'],           // Similarity 0-1
                'vector_id' => $result['id'],
                'entity_type' => $result['metadata']['entity_type'],
                'content' => $this->reconstructContent($result),
                'priority' => $result['metadata']['priority'] ?? 1.0,
                'age_hours' => (time() - $result['metadata']['created_at']) / 3600,
            ];
        }, $results['matches']);
    }

    private function reconstructContent(array $vectorMatch): string
    {
        // Lookup original content from MemoryEmbeddingSync
        $sync = MemoryEmbeddingSync::where(
            'pinecone_vector_id',
            $vectorMatch['id']
        )->first();

        return $sync?->raw_content ?? '[Archived content]';
    }
}
```

### 5.2 Hybrid Retrieval
Combine vector search with traditional DB queries.

```php
class HybridContextRetrieval
{
    public function getFullContext(Contact $contact, Message $message): array
    {
        // 1. Vector search for semantic memories
        $vectorResults = app(VectorRetrievalService::class)->searchRelevantContext(
            contact: $contact,
            query: $message->body,
            topK: 5
        );

        // 2. Query DB for recent notes
        $notes = $contact->notes()
            ->latest()
            ->limit(3)
            ->pluck('note_body')
            ->toArray();

        // 3. Get active rules
        $rules = $contact->rules()
            ->where('is_active', true)
            ->orderBy('priority', 'desc')
            ->pluck('rule_content')
            ->toArray();

        // 4. Combine and rank
        return [
            'semantic_memories' => $this->rankAndPrioritize($vectorResults),
            'recent_notes' => $notes,
            'contact_rules' => $rules,
            'context_score' => $this->calculateContextQuality([...$vectorResults, ...$notes]),
        ];
    }

    private function rankAndPrioritize(array $vectorResults): array
    {
        // Adjust score by age and priority metadata
        foreach ($vectorResults as &$result) {
            $ageDecay = max(0.1, 1.0 - ($result['age_hours'] / 720)); // 30 days = 720 hours
            $result['adjusted_score'] = $result['score'] * $ageDecay * $result['priority'];
        }

        usort($vectorResults, fn($a, $b) => $b['adjusted_score'] <=> $a['adjusted_score']);
        return $vectorResults;
    }
}
```

---

## 6. Memory Decay & Cleanup

### 6.1 Decay Scoring
Older memories become less relevant over time.

```php
class MemoryDecayService
{
    public function calculateDecayScore(int $createdAtTimestamp): float
    {
        $ageSeconds = time() - $createdAtTimestamp;
        $ageHours = $ageSeconds / 3600;
        $ageDays = $ageHours / 24;

        // Linear decay: 100% at day 0, 0% at day 60
        $maxAgeDays = 60;
        $decayScore = max(0, 1.0 - ($ageDays / $maxAgeDays));

        // Exponential falloff in first week
        if ($ageDays < 7) {
            $decayScore = $decayScore ** (7 / $ageDays);
        }

        return $decayScore;
    }

    public function applyDecayToAllVectors()
    {
        // Fetch all vectors from Pinecone
        $allVectors = app(PineconeService::class)->fetchAll();

        foreach ($allVectors as $vector) {
            $createdAt = $vector['metadata']['created_at'];
            $decayScore = $this->calculateDecayScore($createdAt);

            // Update metadata
            app(PineconeService::class)->updateMetadata(
                id: $vector['id'],
                metadata: ['decay_score' => $decayScore]
            );
        }
    }
}

// Run daily
protected function schedule(Schedule $schedule)
{
    $schedule->call(function () {
        app(MemoryDecayService::class)->applyDecayToAllVectors();
    })->dailyAt('03:00');
}
```

### 6.2 Deduplication
Prevent storing duplicate or near-duplicate memories.

```php
class MemoryDeduplicationService
{
    public function shouldUpsert(string $newContent, Contact $contact): bool
    {
        // Embed the new content
        $newEmbedding = app(VectorEmbeddingService::class)->embed($newContent);

        // Search for similar vectors
        $existing = app(PineconeService::class)->query(
            vector: $newEmbedding['vector'],
            topK: 3,
            filter: ['contact_id' => $contact->id]
        );

        // If top match is > 0.95 similarity, it's a duplicate
        if (!empty($existing['matches'])) {
            $topScore = $existing['matches'][0]['score'];
            if ($topScore > 0.95) {
                return false;  // Don't upsert
            }
        }

        return true;  // Safe to upsert
    }
}

// Usage
class SyncContactToVectorOnUpdate implements ShouldQueue
{
    public function handle(ContactProfileUpdated $event)
    {
        $contact = $event->contact;
        $content = $this->buildContent($contact);

        // Check for duplicates
        if (!app(MemoryDeduplicationService::class)->shouldUpsert($content, $contact)) {
            return;  // Skip, it's a duplicate
        }

        // Upsert normally
        ...
    }
}
```

### 6.3 Periodic Cleanup
Remove old, low-relevance vectors.

```php
class CleanupOldVectors extends Command
{
    protected $signature = 'vector:cleanup {--days=60}';

    public function handle()
    {
        $days = $this->option('days');
        $cutoffTimestamp = now()->subDays($days)->timestamp;

        // Fetch all vectors
        $allVectors = app(PineconeService::class)->fetchAll();

        $toDelete = [];
        foreach ($allVectors as $vector) {
            $createdAt = $vector['metadata']['created_at'];
            $decayScore = $vector['metadata']['decay_score'] ?? 1.0;

            // Delete if: old AND low relevance
            if ($createdAt < $cutoffTimestamp && $decayScore < 0.1) {
                $toDelete[] = $vector['id'];
            }
        }

        // Delete in batch
        app(PineconeService::class)->deleteMany($toDelete);

        $this->info("Deleted {$count($toDelete)} old vectors");
    }
}
```

---

## 7. Configuration (.env)

```env
# Pinecone Configuration
PINECONE_API_KEY=your-api-key
PINECONE_INDEX_NAME=nexussoul-memory
PINECONE_ENVIRONMENT=gcp-starter  # or aws-starter

# Embedding Configuration
EMBEDDING_MODEL=text-embedding-004
EMBEDDING_BATCH_SIZE=25
EMBEDDING_MAX_TOKENS=3072

# Vector Search
VECTOR_SEARCH_TOP_K=5
VECTOR_SEARCH_MIN_SIMILARITY=0.75
VECTOR_CACHE_TTL=3600

# Memory Management
VECTOR_DECAY_MAX_DAYS=60
VECTOR_CLEANUP_ENABLED=true
VECTOR_DEDUPLICATION_THRESHOLD=0.95
VECTOR_SYNC_BATCH_SIZE=50
```

---

## 8. Monitoring & Debugging

### 8.1 Vector Health Dashboard
```bash
php artisan vector:status

Output:
═══════════════════════════════════════════════════
       PINECONE VECTOR INDEX STATUS
═══════════════════════════════════════════════════

Index:              nexussoul-memory
Total Vectors:      45,230
Dimension:          768
Memory Used:        ~145 MB

Entity Type Breakdown:
  contact_fact:           12,500  (27.6%)
  conversation_summary:   28,000  (61.9%)
  entity_reference:        4,230  (9.4%)
  global_rule:               500  (1.1%)

Age Distribution:
  < 7 days:    15,000  (33.2%)
  7-30 days:   18,000  (39.8%)
  30-60 days:  10,000  (22.1%)
  > 60 days:    2,230  (4.9%)  ⚠️  Marked for cleanup

Decay Scores:
  High (> 0.8):    30,000  (66.4%)
  Medium (0.5-0.8): 12,000  (26.5%)
  Low (< 0.5):      3,230  (7.1%)  ⚠️  Consider cleanup
```

### 8.2 Testing Similarity Search
```bash
# In Tinker
>>> app(VectorRetrievalService::class)->searchRelevantContext(
      Contact::find(123),
      "When can we call?",
      topK: 5
  );

Output:
[
  {
    "score": 0.92,
    "entity_type": "contact_fact",
    "content": "Prefers calls after 6 PM",
    "priority": 1.0,
    "age_hours": 48
  },
  {
    "score": 0.87,
    "entity_type": "conversation_summary",
    "content": "Customer mentioned availability on weekends",
    "priority": 0.8,
    "age_hours": 120
  },
  ...
]
```

---

## 9. Best Practices

1. **Batch Syncs**: Use nightly batch syncs to avoid continuous embedding costs
2. **Decay Awareness**: Always apply decay scores in retrieval
3. **Deduplication**: Check for duplicates before upserting
4. **Cleanup Schedule**: Run cleanup monthly to prevent bloat
5. **Monitor Costs**: Track embedding API usage (can be expensive at scale)
6. **Hybrid Approach**: Combine vector search with DB queries for best results
7. **Test Queries**: Regularly test search quality with sample queries
8. **Backup Strategy**: Export critical vectors periodically

---

## 10. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| No relevant memories found | Query too specific | Use more general terms or adjust similarity threshold |
| Duplicate vectors | Deduplication not working | Run cleanup and enable deduplication check |
| Search performance slow | Too many vectors | Enable cleanup for old, low-decay vectors |
| High embedding costs | Embedding everything | Implement selective upsert strategy |
| Stale context retrieved | Decay not applied | Verify decay scores being updated |
