# Nexus Web Caching and State Management Architecture

## 1. Storage & Data Structure Strategy

### Client-Side Storage Choice
- Use IndexedDB for chat messages due to message volume, size, structured queries, and quota flexibility.
- Use Local Storage for small static or infrequently changing metadata only if data is lightweight and not sensitive.
- Prefer a hybrid model:
  - IndexedDB for conversation message cache and message metadata.
  - Local Storage for flags, UI preferences, and simple app metadata references.

### Client-Side Data Schema
- `conversations` store/table:
  - `conversationId` (primary key)
  - `title`
  - `lastUpdatedAt`
  - `participantIds`
  - `metadata` (optional JSON blob for static conversation attributes)

- `messages` store/table:
  - `messageId` (primary key)
  - `conversationId` (index)
  - `createdAt`
  - `authorId`
  - `direction` (`inbound` / `outbound`)
  - `status` (`cached`, `sending`, `sent`, `failed`, `synced`)
  - `content` (text payload or structured message object)
  - `attachments` metadata reference if needed
  - `localSequence` or `orderIndex` for stable ordering

- `systemMetadata` store/table:
  - `key` (primary key)
  - `value` (JSON)
  - `cachedAt`
  - `ttl` (if using expiry semantics)

- Use a small Local Storage key structure for lightweight app state:
  - `nexusWeb.ui.theme`
  - `nexusWeb.lastConversationId`
  - `nexusWeb.systemInfoVersion`
  - `nexusWeb.offlineMode`

### Redis Schema for System Instructions
- Store by a deterministic key set for fast lookup and invalidation.
- Example keys:
  - `nexus:web:system_instructions:current`
  - `nexus:web:system_instructions:version`
  - `nexus:web:system_instructions:hash`
- Value payload should contain:
  - `instructionSetId`
  - `instructionText`
  - `updatedAt`
  - optional `metadata` such as `source`, `environment`, `featureTag`
- If multiple instruction profiles exist, use namespaced keys:
  - `nexus:web:system_instructions:<profile>`
- Consider a companion index key for versioning and invalidation workflow:
  - `nexus:web:system_instructions:active_version`

## 2. Cache Invalidation & Update Triggers

### Client-Side (IndexedDB / Local Storage)

#### Save / update triggers
- On new message creation or receipt:
  - Immediately persist the message in IndexedDB for the active conversation.
  - Mark new outgoing messages as `sending` and then update to `sent` or `failed` after server acknowledgement.
- On conversation open or refresh:
  - Load cached messages from IndexedDB before issuing network fetch.
  - Use `lastUpdatedAt` or message `createdAt` range to decide if server sync is required.
- On metadata refresh events:
  - Persist app metadata changes or static info snapshots in `systemMetadata` store.

#### Clear / prune triggers
- On user logout:
  - Clear sensitive caches for the current user session from IndexedDB.
  - Retain non-user-specific static metadata only if explicitly shared across users.
- On explicit user action:
  - Clear conversation cache or all local cache if user chooses to reset or clear history.
- On cache expiry / storage pressure:
  - Implement periodic pruning of oldest conversations or messages beyond a size threshold.
  - Evict only stale or already synced messages first.
- On local vs server reconciliation:
  - If server authorizes a message delete/update, update or remove the corresponding message entry in IndexedDB.
  - If local cache becomes inconsistent due to server-side changes, refresh from server and rebuild the local cache for that conversation.

#### Expiration and versioning
- Use a lightweight expiration strategy for static metadata:
  - Store `cachedAt` and TTL in `systemMetadata`.
  - Revalidate when data age exceeds TTL or when the app detects a newer version from the server.
- Use a version or `ETag` pattern for messages if the backend supports it, to avoid unnecessary refresh.

### Server-Side Redis

#### Cache update triggers
- On admin update of System Instructions:
  - Immediately invalidate or update the Redis key for the affected instruction profile.
  - Increment version/hash and write the new payload atomically.
- On deployment or config change affecting instructions:
  - Refresh or bust Redis cache as part of deployment logic.
- On first request after cache miss:
  - Load from persistent storage and repopulate Redis.

#### Invalidation scenarios
- TTL expiration:
  - Use a short-to-medium TTL if instructions change periodically and strong freshness is needed.
  - Example: `5m-15m` for frequently evolving business rules, or `1h` for stable instructions.
- Manual invalidation:
  - Admin edits or promotion of new system instruction version should force immediate invalidation.
- Version/hash mismatch:
  - Compare `version` or `hash` retrieved from Redis to persistent storage metadata before use.
  - If mismatch detected, reload from source and refresh key.

## 3. UI/UX & DOM Optimization Strategy

### UI component architecture
- Keep the `Message Panel` component persistent in the DOM once rendered.
- Treat static UI elements as application shell components:
  - headers
  - navigation controls
  - conversation list
  - action buttons
- Load or swap only the dynamic `Message Bubble` list when the active conversation changes.

### Component caching strategy
- Use a state container or application-level store to maintain UI state for:
  - active conversation ID
  - loaded message batch IDs
  - scroll position per conversation
  - typing status and pending messages
- The `Message Panel` should be a stable wrapper that receives data via props/state instead of re-mounting.
- Implement a message view that can switch source data using a keyed render strategy:
  - keep the same panel shell alive
  - swap the inner message list data source for the selected conversation
- Preserve static toolbar and controls during conversation switches.

### Behavioral workflow
- On conversation switch:
  - keep the panel container rendered
  - load cached messages from IndexedDB and hydrate the in-memory state
  - render only `Message Bubble` nodes for the new conversation
  - update UI metadata (conversation title, participants, last activity) without rebuilding static controls
- On navigation within the app:
  - keep any shared shell or layout components mounted globally
  - only swap the content region that depends on active conversation or selected page

### Performance-focused DOM strategy
- Use `virtualized rendering` or windowing for message bubbles when conversation history is long.
- Keep button, header, and toolbar markup outside the conversation-specific render path.
- Avoid full tree reconciliation by minimizing re-render scope to the message list and state changes directly tied to it.

## 4. Edge Cases, Missing Details & Pro Proposals

### Cross-tab synchronization
- Use `BroadcastChannel` or `storage` events to synchronize active conversation state and message cache status across tabs.
- When one tab receives a new message or updates a cache entry, broadcast a lightweight event so other tabs can refresh the relevant conversation if open.
- Keep synchronization limited to IDs and update timestamps, not full payloads.

### Pagination / lazy loading
- Store messages in IndexedDB in pages or ranges by `conversationId` and `createdAt`.
- Load the latest window of messages on conversation open and lazily fetch older pages on scroll-up.
- Keep a cursor or page pointer in the in-memory state for each conversation.
- Defer fetching or loading older messages until user scrolls near the top.

### Offline handling
- Let the app operate in read-only mode for cached conversations when offline.
- Persist outgoing messages locally with a `pending` status and retry when connectivity returns.
- Show explicit offline indicators and sync status for the conversation.
- On reconnect, reconcile pending messages, fetch updates, and merge deltas into IndexedDB.

### Storage quota management
- Recognize browser Local Storage quotas (~5MB) and avoid using it for message content.
- Use IndexedDB for larger and structured caches.
- Apply a cap on stored messages per conversation or per user, for example:
  - keep the most recent `N` messages or last `X` days of history
  - prune older cached content based on storage pressure
- Use a storage budget policy and record usage heuristics in IndexedDB metadata.

### Additional performance strategies
- Optimistic UI updates:
  - show user-sent messages immediately in the panel with a pending state
  - update status once the server confirms delivery or reports failure
- Differential sync / delta fetch:
  - request only new messages or changes since the last known `messageTimestamp`
  - avoid reloading the full conversation history on each refresh
- Pre-warm static metadata cache on startup:
  - load system instructions and app metadata from cache first, then refresh in the background
- Use a versioned cache stamp for system instructions and static info
  - if the backend returns a new version ID, update local and Redis caches explicitly

## Summary
- IndexedDB is the best fit for message caching and local state persistence, while Local Storage should be reserved for lightweight flags and UI preferences.
- Redis should use deterministic keys and version/hash metadata for `System Instructions` to support fast reads and safe invalidation.
- Cache invalidation must be event-driven: new messages write locally; admin updates invalidate Redis; logout and expiration clear stale state.
- Architect the UI so the `Message Panel` and static shell remain mounted, swapping only the message list contents.
- Add robust edge case handling for cross-tab sync, offline mode, pagination, and storage quota pressure.

This architecture keeps Nexus Web responsive, reduces redundant network load, and preserves a smooth UI experience while supporting efficient cache lifecycle management.