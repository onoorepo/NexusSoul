# 👤 Contact Intelligence System: Unified Profile Architecture

## 1. Overview
The **Contact Intelligence System** is a comprehensive hub for managing all information about a contact. It aggregates relational data (MySQL) and semantic data (Pinecone vectors) to provide a 360-degree view that enables intelligent, context-aware AI interactions and administrative management.

---

## 2. System Architecture

### 2.1 Data Integration Model
```
┌─────────────────────────────────────────────────────────────┐
│           CONTACT INTELLIGENCE HUB                          │
└──────────────┬───────────────────────┬──────────────────────┘
               │                       │
        ┌──────▼──────┐        ┌───────▼────────┐
        │ RELATIONAL  │        │  SEMANTIC      │
        │ MySQL Data  │        │  Vector Data   │
        └──────┬──────┘        └───────┬────────┘
               │                       │
               │                       │
        ┌──────▼──────────────────────▼──────┐
        │   UNIFIED PROFILE LAYER            │
        │  (ContactHubService)               │
        └──────┬─────────────────────────────┘
               │
    ┌──────────┼──────────────┐
    │          │              │
    ▼          ▼              ▼
  API      UI/Livewire   Agent Tools
  Layer     Components     Toolbox
```

---

## 3. Core Components

### 3.1 Contact Model (Extended)
```php
class Contact extends Model
{
    protected $fillable = [
        // Basic Info
        'phone_number',         // Primary WhatsApp ID
        'secondary_phone',      // Backup phone
        'whatsapp_id',         // Normalized WhatsApp ID
        'name',                // Display name
        'email',               // Email contact
        
        // Communication Channels
        'social_handles',      // JSON: { "x": "@handle", "linkedin": "...", ... }
        'preferences',         // JSON: { "language": "ar", "timezone": "UTC+2", ... }
        
        // AI Perception
        'character_traits',    // JSON: { "sentiment": "positive", "formality": "casual", ... }
        'events',             // JSON: { "last_contact": "2026-05-12", "birthday": "1990-03-15", ... }
        
        // Configuration
        'sensitivity_level',   // Enum: low, medium, high (affects AI tone)
        'engagement_mode',     // Enum: auto, manual, copilot, gatekeeper
        'metadata',           // Flexible JSON storage
    ];

    // Relationships to Intelligence Components
    public function rules(): HasMany { ... }          // Contact Rules
    public function notes(): HasMany { ... }          // Administrative Notes
    public function customFields(): HasMany { ... }   // Dynamic Fields
    public function tags(): HasMany { ... }           // Color-coded Tags
    public function conversations(): HasMany { ... }  // Message History
    public function memories(): HasMany { ... }       // Vector DB Sync
}
```

### 3.2 Intelligence Sub-Models

#### Contact Rules
Guidelines for AI behavior when interacting with this contact.

```php
class ContactRule extends Model
{
    protected $fillable = ['contact_id', 'rule_content', 'priority', 'is_active'];

    // Example rules:
    // "Always respond in formal Arabic"
    // "Prefer email over WhatsApp for sensitive topics"
    // "Do not mention pricing unless asked"
}

// Usage in AI prompt injection:
$rules = $contact->rules()
    ->where('is_active', true)
    ->orderBy('priority', 'desc')
    ->pluck('rule_content')
    ->implode("\n");

$systemPrompt = "Global rules:\n{$systemRules}\n\nContact-specific rules:\n{$rules}";
```

#### Contact Notes
Internal administrative notes for human operators.

```php
class ContactNote extends Model
{
    protected $fillable = ['contact_id', 'note_body'];
    
    // Auto-timestamps created_at for chronological tracking
    public function author() { return $this->belongsTo(User::class); }
}

// Example notes:
// "Customer complained about service on 2026-05-10"
// "Prefers email communication after 6 PM"
// "Discussed renewal on call"
```

#### Contact Custom Fields
Extensible schema for business-specific attributes.

```php
class ContactCustomField extends Model
{
    protected $fillable = ['contact_id', 'field_key', 'field_value'];
    
    // Examples:
    // field_key: "company_size", field_value: "50-200 employees"
    // field_key: "renewal_date", field_value: "2026-12-31"
    // field_key: "account_manager", field_value: "John Doe"
}

// Retrieve custom field
$companySize = $contact->customFields()
    ->where('field_key', 'company_size')
    ->value('field_value');
```

#### Contact Tags
Color-coded labels for rapid categorization and filtering.

```php
class ContactTag extends Model
{
    protected $fillable = ['contact_id', 'tag_name', 'color_code'];
    
    // Examples:
    // tag_name: "VIP", color_code: "#FF6B6B" (red)
    // tag_name: "High-Risk", color_code: "#FFA940" (orange)
    // tag_name: "Potential Churn", color_code: "#FAAD14" (yellow)
}

// Bulk tag filtering
$vipContacts = Contact::whereHas('tags', function ($q) {
    $q->where('tag_name', 'VIP');
})->get();
```

---

## 4. Memory & Vector Integration

### 4.1 Vector Memory Sync
Links MySQL records to Pinecone vectors for semantic retrieval.

```php
class MemoryEmbeddingSync extends Model
{
    protected $fillable = [
        'entity_type',        // 'contact_fact', 'rule_snapshot', 'conversation_summary'
        'entity_id',         // MySQL record ID
        'pinecone_vector_id', // Pinecone namespace/ID
        'raw_content',       // Text that was embedded
        'embedding_model',   // Model used (text-embedding-004)
        'last_synced_at',   // Last update timestamp
    ];
    
    public function entity() { return $this->morphTo(); }
}

// Sync a contact's profile to vector DB
function syncContactToVector(Contact $contact)
{
    $content = $contact->name . " - " 
        . implode(", ", $contact->rules->pluck('rule_content')->toArray());

    $embedding = app(VectorService::class)->embed($content);
    
    MemoryEmbeddingSync::updateOrCreate(
        [
            'entity_type' => 'contact_fact',
            'entity_id' => $contact->id,
        ],
        [
            'pinecone_vector_id' => $embedding['id'],
            'raw_content' => $content,
            'last_synced_at' => now(),
        ]
    );
}
```

### 4.2 Retrieving Contact Context for AI
```php
function getContactContextForAI(Contact $contact): array
{
    return [
        // Relational data
        'basic_info' => [
            'name' => $contact->name,
            'phone' => $contact->phone_number,
            'email' => $contact->email,
            'language' => $contact->preferences['language'] ?? 'en',
        ],
        
        // Rules (injected into system prompt)
        'rules' => $contact->rules()
            ->where('is_active', true)
            ->orderBy('priority', 'desc')
            ->pluck('rule_content')
            ->toArray(),
        
        // Semantic memories (vector retrieval)
        'memories' => app(VectorService::class)->search(
            query: $currentMessage,  // The incoming message
            metadata_filters: [
                'entity_type' => 'contact_fact',
                'contact_id' => $contact->id,
            ],
            top_k: 5  // Top 5 relevant memories
        ),
        
        // Custom traits
        'character' => $contact->character_traits ?? [],
        
        // Recent notes (for admin context)
        'recent_notes' => $contact->notes()
            ->latest()
            ->limit(3)
            ->pluck('note_body')
            ->toArray(),
    ];
}

// In NexusAgent, before generating response:
$context = getContactContextForAI($contact);
$systemPrompt = buildSystemPrompt($context);  // Injects all context
$response = app(GeminiService::class)->generate($systemPrompt, ...);
```

---

## 5. ContactHubService: Granular Architecture

### 5.1 Atomic Action Classes
Each action is a single-responsibility class.

```php
// Example: Update a contact attribute
class UpdateContactAttribute
{
    public function handle(Contact $contact, string $attribute, mixed $value): void
    {
        $contact->update([$attribute => $value]);
        
        // Trigger event for side effects
        event(new ContactProfileUpdated($contact, 'attribute_updated', $attribute));
        
        // Log change
        MissionRegistry::create([
            'entity_type' => 'contact',
            'entity_id' => $contact->id,
            'action' => 'UPDATE_ATTRIBUTE',
            'metadata' => ['attribute' => $attribute, 'new_value' => $value],
        ]);
    }
}

// Usage
app(UpdateContactAttribute::class)->handle($contact, 'name', 'New Name');
```

```php
// Example: Add a memory/fact
class StoreNeuralMemory
{
    public function handle(Contact $contact, string $fact): string
    {
        // 1. Store in vector DB
        $vectorId = app(VectorService::class)->embed(
            text: $fact,
            metadata: [
                'entity_type' => 'contact_fact',
                'contact_id' => $contact->id,
                'source' => 'ai_conversation',
            ]
        );

        // 2. Sync to MySQL
        $sync = MemoryEmbeddingSync::create([
            'entity_type' => 'contact_fact',
            'entity_id' => $contact->id,
            'pinecone_vector_id' => $vectorId,
            'raw_content' => $fact,
        ]);

        // 3. Trigger event
        event(new MemoryStored($contact, $fact));

        return $vectorId;
    }
}

// Usage
$vectorId = app(StoreNeuralMemory::class)->handle(
    $contact,
    "Customer prefers to be called 'Ahmed' instead of formal name"
);
```

```php
// Example: Fetch complete profile
class FetchCompleteProfile
{
    public function handle(Contact $contact): array
    {
        return [
            'contact' => $contact->only([
                'id', 'name', 'phone_number', 'email', 'social_handles', 
                'preferences', 'character_traits', 'engagement_mode'
            ]),
            
            'rules' => $contact->rules()
                ->where('is_active', true)
                ->select('id', 'rule_content', 'priority')
                ->orderBy('priority', 'desc')
                ->get()
                ->toArray(),
            
            'notes' => $contact->notes()
                ->select('id', 'note_body', 'created_at')
                ->latest()
                ->limit(10)
                ->get()
                ->toArray(),
            
            'tags' => $contact->tags()
                ->select('id', 'tag_name', 'color_code')
                ->get()
                ->toArray(),
            
            'custom_fields' => $contact->customFields()
                ->select('field_key', 'field_value')
                ->get()
                ->toArray(),
            
            'memories' => MemoryEmbeddingSync::where('entity_type', 'contact_fact')
                ->where('entity_id', $contact->id)
                ->select('id', 'raw_content', 'last_synced_at')
                ->get()
                ->toArray(),
        ];
    }
}

// Usage
$fullProfile = app(FetchCompleteProfile::class)->handle($contact);
```

### 5.2 Event-Driven Side Effects
```php
// Event fired when profile is updated
class ContactProfileUpdated
{
    public function __construct(
        public Contact $contact,
        public string $action,
        public ?string $attribute = null
    ) {}
}

// Listener 1: Sync to vector DB
class SyncContactToVectorOnProfileUpdate
{
    public function handle(ContactProfileUpdated $event)
    {
        // Rebuild vector for this contact
        app(StoreNeuralMemory::class)->handle(
            $event->contact,
            "Updated profile: {$event->attribute}"
        );
    }
}

// Listener 2: Broadcast UI update (Livewire)
class BroadcastContactProfileUpdate
{
    public function handle(ContactProfileUpdated $event)
    {
        event(new BroadcastContactUpdate($event->contact));
    }
}

// Listener 3: Log to mission registry
class LogContactProfileChange
{
    public function handle(ContactProfileUpdated $event)
    {
        MissionRegistry::create([
            'entity_type' => 'contact',
            'entity_id' => $event->contact->id,
            'event_type' => 'CONTACT_UPDATED',
            'message' => "Contact profile updated: {$event->action}",
            'metadata' => ['attribute' => $event->attribute],
        ]);
    }
}

// Register listeners in EventServiceProvider
protected $listen = [
    ContactProfileUpdated::class => [
        SyncContactToVectorOnProfileUpdate::class,
        BroadcastContactProfileUpdate::class,
        LogContactProfileChange::class,
    ],
];
```

### 5.3 ContactHubService Orchestrator
```php
class ContactHubService
{
    public function __construct(
        private UpdateContactAttribute $updateAttribute,
        private StoreNeuralMemory $storeMemory,
        private FetchCompleteProfile $fetchProfile,
    ) {}

    // Atomic operations
    public function updateAttribute(Contact $contact, string $attr, mixed $value)
    {
        return $this->updateAttribute->handle($contact, $attr, $value);
    }

    public function storeMemory(Contact $contact, string $fact): string
    {
        return $this->storeMemory->handle($contact, $fact);
    }

    public function getProfile(Contact $contact): array
    {
        return $this->fetchProfile->handle($contact);
    }

    // Composite operations
    public function updateCompleteProfile(Contact $contact, array $data): void
    {
        DB::transaction(function () use ($contact, $data) {
            // Update basic info
            if (isset($data['basic_info'])) {
                foreach ($data['basic_info'] as $attr => $value) {
                    $this->updateAttribute->handle($contact, $attr, $value);
                }
            }

            // Add rules
            if (isset($data['rules'])) {
                foreach ($data['rules'] as $rule) {
                    $contact->rules()->create([
                        'rule_content' => $rule['content'],
                        'priority' => $rule['priority'] ?? 0,
                    ]);
                }
            }

            // Add notes
            if (isset($data['notes'])) {
                foreach ($data['notes'] as $note) {
                    $contact->notes()->create(['note_body' => $note]);
                }
            }

            // Store memories
            if (isset($data['memories'])) {
                foreach ($data['memories'] as $memory) {
                    $this->storeMemory->handle($contact, $memory);
                }
            }
        });

        // Single event fire for all changes
        event(new ContactProfileUpdated($contact, 'bulk_update'));
    }
}

// Usage
$hubService = app(ContactHubService::class);
$hubService->updateCompleteProfile($contact, [
    'basic_info' => ['name' => 'Ahmed', 'preferences' => ['language' => 'ar']],
    'rules' => [
        ['content' => 'Always respond in Arabic', 'priority' => 10],
        ['content' => 'Formal tone only', 'priority' => 5],
    ],
    'notes' => ['VIP customer', 'Mentioned product interest'],
    'memories' => [
        'Prefers evening calls',
        'CEO of XYZ Company',
    ],
]);
```

---

## 6. RESTful API Endpoints

### 6.1 Atomic Endpoints
```
GET    /api/contacts/{id}                    # Fetch basic contact info
POST   /api/contacts/{id}                    # Update contact
GET    /api/contacts/{id}/rules              # List all rules
POST   /api/contacts/{id}/rules              # Add a rule
PUT    /api/contacts/{id}/rules/{ruleId}     # Update rule
DELETE /api/contacts/{id}/rules/{ruleId}     # Delete rule

GET    /api/contacts/{id}/notes              # List notes
POST   /api/contacts/{id}/notes              # Add note
DELETE /api/contacts/{id}/notes/{noteId}     # Delete note

GET    /api/contacts/{id}/tags               # List tags
POST   /api/contacts/{id}/tags               # Add tag
DELETE /api/contacts/{id}/tags/{tagId}       # Delete tag

GET    /api/contacts/{id}/memories           # List vector memories
POST   /api/contacts/{id}/memories           # Store memory
DELETE /api/contacts/{id}/memories/{memId}   # Delete memory

GET    /api/contacts/{id}/custom-fields      # List custom fields
POST   /api/contacts/{id}/custom-fields      # Set custom field
```

### 6.2 Composite Endpoints
```
GET    /api/hub/contacts/{id}                # Full profile (all data)
POST   /api/hub/contacts/{id}                # Update entire profile atomically
GET    /api/hub/contacts/{id}/context        # AI context (for agents)
POST   /api/hub/contacts/{id}/sync-vector    # Manually sync to Pinecone
```

### 6.3 Response Examples
```json
GET /api/hub/contacts/123
{
  "id": 123,
  "name": "Ahmed Saad",
  "phone_number": "20123456789",
  "engagement_mode": "copilot",
  "rules": [
    {
      "id": 1,
      "rule_content": "Always respond in formal Arabic",
      "priority": 10
    }
  ],
  "tags": [
    {
      "id": 5,
      "tag_name": "VIP",
      "color_code": "#FF6B6B"
    }
  ],
  "memories": [
    {
      "id": 42,
      "raw_content": "Prefers email over WhatsApp",
      "last_synced_at": "2026-05-12T10:30:00Z"
    }
  ],
  "custom_fields": [
    {
      "field_key": "company_size",
      "field_value": "50-200 employees"
    }
  ]
}
```

---

## 7. Agent Tools: "Swiss Army Knife"

### 7.1 ToolBox Methods for AI Agents
```php
class ContactIntelligenceTool
{
    // Query contact info
    public function getContactInfo(int $contactId): array { ... }
    
    // Get all active rules
    public function getContactRules(int $contactId): array { ... }
    
    // Search contact memories
    public function searchMemories(int $contactId, string $query, int $topK = 5): array { ... }
    
    // Store a new memory
    public function storeMemory(int $contactId, string $memory): void { ... }
    
    // Get recent notes
    public function getContactNotes(int $contactId, int $limit = 5): array { ... }
    
    // Check tags
    public function hasTag(int $contactId, string $tagName): bool { ... }
    
    // Get custom field value
    public function getCustomField(int $contactId, string $fieldKey): ?string { ... }
}

// Usage in AI prompt (ReAct loop):
// Agent thinking: "I need to know the customer's language preference"
// Agent calls: search_knowledge("language_preference", contact_id=123)
// Tool returns: { "preference": "ar_AE", "formality": "formal" }
// Agent reason: "Respond in formal Arabic"
```

---

## 8. Monitoring & Health Checks

### 8.1 Profile Completeness Score
```php
function getContactProfileCompletenesScore(Contact $contact): int
{
    $score = 0;
    $maxScore = 100;

    // Basic info: 20 points
    $score += !empty($contact->name) ? 5 : 0;
    $score += !empty($contact->email) ? 5 : 0;
    $score += !empty($contact->preferences) ? 5 : 0;
    $score += !empty($contact->character_traits) ? 5 : 0;

    // Rules: 20 points
    $score += ($contact->rules()->count() > 0) ? 10 : 0;
    $score += ($contact->rules()->count() >= 3) ? 10 : 0;

    // Tags: 20 points
    $score += ($contact->tags()->count() > 0) ? 20 : 0;

    // Memories: 20 points
    $memCount = MemoryEmbeddingSync::where('entity_type', 'contact_fact')
        ->where('entity_id', $contact->id)
        ->count();
    $score += min($memCount * 4, 20);

    // Notes: 20 points
    $score += ($contact->notes()->count() > 0) ? 10 : 0;
    $score += ($contact->notes()->count() >= 5) ? 10 : 0;

    return min($score, 100);
}

// Output: 85/100 (85% profile completeness)
```

---

## 9. Best Practices

1. **Always Use the Hub**: Never directly query contact data; use ContactHubService
2. **Atomic Updates**: Keep individual updates focused and logged
3. **Event-Driven**: Use events for loose coupling between components
4. **Lazy Load**: Load related data only when needed (use relationships)
5. **Vector Sync**: Schedule periodic syncing of critical changes to Pinecone
6. **Audit Trail**: Log all changes for compliance and debugging
7. **AI Context**: Always inject rules + recent memories before AI reasoning
8. **Rate Limiting**: Cache frequently-accessed profiles to reduce DB load

---

## 10. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| AI ignores contact rules | Rules not injected into prompt | Verify ContactContextForAI includes rules |
| Vector sync fails | Pinecone unavailable | Check Vector DB connectivity |
| Stale contact data | Cache not invalidated | Clear cache after profile updates |
| Memory bloat | Too many embeddings | Implement deduplication and cleanup |
