# ⚡ Performance Optimization & Caching Strategy

## 1. Database Query Optimization

### 1.1 Indexing Strategy
```sql
-- Contact queries
ALTER TABLE contacts ADD INDEX idx_phone_number (phone_number);
ALTER TABLE contacts ADD INDEX idx_engagement_mode (engagement_mode);
ALTER TABLE contacts ADD INDEX idx_sensitivity_level (sensitivity_level);

-- Message queries
ALTER TABLE messages ADD INDEX idx_conversation_id_created (conversation_id, created_at);
ALTER TABLE messages ADD INDEX idx_remote_id (remote_id);

-- Vector sync
ALTER TABLE memory_embedding_syncs ADD INDEX idx_entity (entity_type, entity_id);

-- Agent tasks
ALTER TABLE agent_tasks ADD INDEX idx_status_created (status, created_at);
ALTER TABLE agent_tasks ADD INDEX idx_is_paused (is_paused);
```

### 1.2 Query Optimization Patterns
```php
// ❌ Bad: N+1 query
$contacts = Contact::all();
foreach ($contacts as $contact) {
    echo $contact->conversations()->count();  // Separate query per contact!
}

// ✅ Good: Eager loading
$contacts = Contact::withCount('conversations')->get();
foreach ($contacts as $contact) {
    echo $contact->conversations_count;  // No extra queries
}

// ✅ Better: Selective columns
$contacts = Contact::select('id', 'name', 'phone_number')
    ->withCount('conversations')
    ->get();

// Avoid expensive JSON queries
// ❌ Bad
Contact::where('metadata->language', 'ar')->get();

// ✅ Good - add column for frequent filters
ALTER TABLE contacts ADD COLUMN language VARCHAR(10) AFTER metadata;
Contact::where('language', 'ar')->get();
```

---

## 2. Response Caching

### 2.1 HTTP Response Cache
```php
// Cache API responses for 1 hour
Route::get('/api/contacts/{id}', function (Contact $contact) {
    return Cache::remember("contact.{$contact->id}", 3600, function () use ($contact) {
        return new ContactResource($contact->load('rules', 'tags'));
    });
});

// Cache invalidation on update
Contact::updated(function (Contact $contact) {
    Cache::forget("contact.{$contact->id}");
    Cache::tags(['contact'])->flush();  // Flush related caches
});
```

### 2.2 Query Result Caching
```php
// Cache contact full profile for 30 minutes
$profile = Cache::remember(
    "contact.profile.{$contactId}",
    1800,
    function () use ($contactId) {
        return app(FetchCompleteProfile::class)->handle(
            Contact::find($contactId)
        );
    }
);

// Manual cache invalidation
Cache::forget("contact.profile.{$contactId}");
```

---

## 3. Vector Search Optimization

### 3.1 Vector Query Caching
```php
// Cache frequently-searched queries
$cachedResults = Cache::remember(
    "vector.search.{$contactId}.{$hash}",
    600,  // 10 minutes
    function () use ($contact, $query) {
        return app(VectorRetrievalService::class)
            ->searchRelevantContext($contact, $query);
    }
);
```

---

## 4. Queue & Background Job Optimization

### 4.1 Job Batching
```php
// Instead of dispatching 1000 jobs individually
foreach ($contacts as $contact) {
    ProcessContactBatch::dispatch($contact);  // 1000 jobs!
}

// Batch them
Bus::batch($contacts->map(fn ($contact) =>
    new ProcessContactBatch($contact)
))->dispatch();

// Or use chunking in schedule
protected function schedule(Schedule $schedule)
{
    $schedule->call(function () {
        Contact::chunk(100, function ($contacts) {
            foreach ($contacts as $contact) {
                ProcessContactAnalysis::dispatch($contact);
            }
        });
    })->dailyAt('02:00');
}
```

### 4.2 Job Prioritization
```php
// High priority: User-facing
dispatch(new RespondToMessage($message))->onQueue('high');

// Low priority: Batch
dispatch(new DailyAnalysis())->onQueue('low')->delay(minutes: 30);

// Critical: Immediate
dispatch(new AlertAdmin())->onQueue('critical')->afterResponse();
```

---

## 5. Redis Caching Layers

### 5.1 Multi-Level Cache
```php
// L1: In-Process Cache (5 sec)
$contact = cache()->remember(
    "contact.{$id}",
    5,  // Very short
    fn () => $this->getFromDB($id)
);

// L2: Redis Cache (1 hour)
Cache::store('redis')->remember(
    "contact.profile.{$id}",
    3600,
    fn () => $this->buildProfile($id)
);

// L3: Database (source of truth)
// Only hit if L1 and L2 miss
```

### 5.2 Cache Warming
```php
// Warm cache at startup/maintenance window
class WarmCaches extends Command
{
    public function handle()
    {
        // Pre-load frequently accessed items
        $contacts = Contact::where('engagement_mode', 'auto')->get();

        foreach ($contacts as $contact) {
            Cache::put(
                "contact.rules.{$contact->id}",
                $contact->rules()->where('is_active', true)->get(),
                3600
            );
        }
    }
}
```

---

## 6. API Response Optimization

### 6.1 Pagination
```php
// Always paginate large result sets
Route::get('/api/messages', function () {
    return Message::paginate(50);  // Default 50 per page
    // vs. Message::all() which returns everything
});

// Cursor-based pagination for large datasets
return Message::cursor()->filter(...)->map(...);
```

### 6.2 Field Selection & Relationships
```php
// Minimize data transfer
Route::get('/api/contacts', function () {
    // ❌ Return everything including JSON columns
    return Contact::paginate();

    // ✅ Return only needed fields
    return Contact::select('id', 'name', 'phone_number')
        ->with('tags:id,tag_name')  // Load related data
        ->paginate();
});
```

---

## 7. Template & View Optimization

### 7.1 Livewire Component Optimization
```php
// ❌ Bad: Rerender entire component
class ContactProfile extends Component
{
    public function updateRule($ruleId, $content)
    {
        Rule::find($ruleId)->update(['content' => $content]);
        $this->dispatch('refresh');  // Full rerender!
    }
}

// ✅ Good: Target specific portion
public function updateRule($ruleId, $content)
{
    Rule::find($ruleId)->update(['content' => $content]);
    $this->dispatch('ruleUpdated', ['id' => $ruleId]);  // Specific update
}
```

### 7.2 View Caching
```php
// Cache compiled views
php artisan view:cache
php artisan view:clear  // Clear on deployment

// Use view fragments
@include('partials.contact-header', ['contact' => $contact])  // Reusable
```

---

## 8. API Rate Limiting & Throttling

### 8.1 Smart Throttling
```php
// Adapt response complexity based on quota
if (GeminiQuotaMonitor::isNearing Limit()) {
    // Return cached/simplified responses
    return SimplifiedResponse::from($data);
} else {
    // Return full detailed response
    return DetailedResponse::from($data);
}
```

---

## 9. Monitoring Performance

### 9.1 Query Performance Metrics
```bash
# Log slow queries (>100ms)
php artisan db:monitor --slow=100

# Identify N+1 queries
composer require barryvdh/laravel-debugbar
# Check debugbar queries tab
```

### 9.2 Cache Hit Rate
```php
// Track cache efficiency
Log::info('Cache Hit Rate', [
    'hits' => $cache->hits(),
    'misses' => $cache->misses(),
    'hit_rate' => $cache->hitRate() . '%',
]);
```

---

## 10. Configuration (.env)

```env
# Cache Configuration
CACHE_DRIVER=redis
CACHE_DEFAULT_TTL=3600

# Query Caching
DB_QUERY_CACHE_ENABLED=true
QUERY_CACHE_TTL=1800

# Vector Search Cache
VECTOR_CACHE_ENABLED=true
VECTOR_CACHE_TTL=600

# Performance
MAX_QUERY_TIMEOUT_MS=5000
RESPONSE_COMPRESSION=true
```

---

## 11. Optimization Checklist

- [ ] Indexes created on frequently-queried columns
- [ ] N+1 queries eliminated
- [ ] Eager loading implemented
- [ ] Pagination added to large result sets
- [ ] Caching strategy implemented
- [ ] Cache invalidation on updates
- [ ] API responses minimized
- [ ] Slow queries identified and optimized
