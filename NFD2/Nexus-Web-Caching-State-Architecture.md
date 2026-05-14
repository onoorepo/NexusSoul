# Nexus Web Caching and State Management Architecture

## 1. Storage & Data Structure Strategy

### Client-Side Storage Choice
- Use IndexedDB for chat messages and larger cached objects.
  - Reason: chat history can grow beyond Local Storage quota and IndexedDB is optimized for structured data and larger volumes.
- Use Local Storage for small, static metadata and flags that need immediate synchronous access.
  - Example: current conversation ID, UI display mode, user preferences, and last sync timestamps.

### Client-Side Data Schema

#### Messages Store
- Store messages per conversation in a dedicated object store.
- Schema concept:
  - conversationId: unique conversation identifier
  - messageId: unique message identifier
  - timestamp: message creation/receipt time
  - sender: user/system/assistant metadata
  - content: message text or payload
  - status: delivered, pending, error, synced
  - metadata: attachments, role, conversation state markers
- Index keys:
  - conversationId + timestamp: for ordered retrieval
  - conversationId + messageId: for updates and deduplication

#### Conversation Summary / Metadata Store
- Store conversation-level metadata separately from full message history.
- Schema concept:
  - conversationId
  - title
  - lastMessagePreview
  - unreadCount
  - updatedAt
  - participantState
  - localDraftText

#### Static App Metadata Store
- Store infrequently changed application data in an object store named `staticInfo`.
- Schema concept:
  - key: metadata key name
  - value: serialized object
  - updatedAt: last cache refresh time
- Use this for items such as:
  - application settings
  - feature flags
  - supported message types
  - static content references

### Redis Schema for System Instructions
- Use Redis to cache the current active system instruction object.
- Recommended key structure:
  - `nexus:system_instructions:current`
  - `nexus:system_instructions:version:<id>` for versioned instructions if needed
- Stored value:
  - serialized JSON containing the full system prompt/instruction payload
  - metadata fields: version, updatedAt, author, activeFlag
- Optional secondary keys:
  - `nexus:system_instructions:etag` for cache validation
  - `nexus:system_instructions:last_updated` for TTL and invalidation auditing

## 2. Cache Invalidation & Update Triggers

### Client-Side Cache Lifecycle

#### When to Save
- New message arrival from server or user sends a message:
  - Persist immediately to IndexedDB under the relevant `conversationId`.
  - Save message drafts or pending messages with a `pending` status.
- Conversation metadata changes:
  - Update conversation summary store when a message is appended or status changes.
- Static app metadata refresh:
  - Save on first app load and subsequent controlled refreshes.

#### When to Update
- Message edits or corrections:
  - Update existing message record by `conversationId + messageId`.
- Message delivery status change:
  - Update the `status` field for optimistic UI and sync state.
- Conversation status changes:
  - Update unread counts, last-read cursor, or active labels.
- Remote sync success after offline mode:
  - Mark pending messages as synced and update local message record timestamps.

#### When to Clear
- User logs out:
  - Clear conversation-specific data from IndexedDB if privacy requires.
  - Optionally preserve static app metadata if safe and intended.
- User explicitly clears cache or resets conversation state.
- Application upgrade / migration requiring schema reset:
  - Migrate or purge stale IndexedDB store if version schema changes.

### Local Storage / IndexedDB Sync Rules
- Use Local Storage only for small state pointers and not as the primary message store.
- Use IndexedDB as the authoritative client-side cache for full message threads.
- Use a sync marker in Local Storage or IndexedDB to record the last successful server sync timestamp for each conversation.
- Resolve conflicts by favoring the server version when a timestamp indicates newer data, but preserve local pending messages until they are acknowledged.

### Redis Cache Invalidation for System Instructions

#### When to Update Redis
- Admin updates the system instruction content:
  - Immediately write updated JSON to Redis and optionally bump a version key.
- System instructions deployment or configuration change:
  - Refresh Redis content after any `system_instructions` data source update.\n
#### When to Invalidate
- TTL expiration:
  - Use a moderate TTL such as 5–15 minutes only if the source may change frequently.
  - If system instructions are very stable, use a long TTL and rely on explicit invalidation instead.
- Cache miss:
  - On a miss, load from the database and repopulate Redis.
- Admin forced refresh or stale checksum detection:
  - Invalidate when the database record version/etag differs from Redis metadata.

#### Recommended Redis Workflow
- Primary access path:
  - Check `nexus:system_instructions:current` on request.
  - If present, use cached value.
  - If absent, load from DB, set Redis, then use.
- Invalidation path:
  - Admin update triggers a cache replacement step rather than delete if consistent state is required.
  - Maintain a `version` marker or `last_updated` timestamp to detect stale data across distributed services.

## 3. UI/UX & DOM Optimization Strategy

### Component Architecture
- Design a persistent layout shell that remains mounted while navigating.
  - Shell includes header, navigation, action buttons, and the message panel container.
- Keep the message bubble list as the only dynamic viewport content swapped on conversation change.
- Use a component tree where the Message Panel is a reusable container and the bubble renderer only refreshes message items.

### UI State Caching Strategy
- Separate UI state into:
  - global static UI state (buttons, headers, panels)
  - conversation-specific state (message list, draft text, scroll position)
- Cache static components in memory:
  - avoid unmounting headers, sidebar, and panel frame during navigation.
  - preserve component instances for reusable controls.
- Use a lightweight conversation context store:
  - swap `activeConversationId` and reload only the message item list.
  - reuse the same Message Panel chrome and controls.

### DOM Update Minimization
- Only patch DOM nodes for changed message bubbles instead of rebuilding the full panel.
- Use keyed rendering for message items so adding, removing, or updating messages is incremental.
- Preserve scroll position or apply targeted scrolling logic when switching conversations.
- Cache message list metadata and pagination state per conversation to avoid repeated state re-computation.

### Specific Requirement Fulfillment
- Keep the Message Panel component mounted across route or conversation changes by storing its container state outside of the conversation-specific update cycle.
- On conversation switch:
  - retrieve cached messages from IndexedDB or in-memory conversation cache
  - update only the `Message Bubbles` subcomponent
  - keep static elements such as buttons, headers, and toolbars intact
- For static elements:
  - treat them as application chrome with a lifetime longer than conversation state
  - bind them to global app state changes, not conversation-swapped state

## 4. Edge Cases, Missing Details & Pro Suggestions

### Cross-Tab Synchronization
- Use the browser `storage` event or BroadcastChannel for cross-tab sync.
- When a conversation changes in one tab:
  - broadcast the `activeConversationId`, new message arrival, and sync status.
  - update in other tabs without reloading the full application.
- Resolve race conditions by comparing timestamps and version markers.

### Pagination / Lazy Loading
- Implement conversation message paging in IndexedDB:
  - load recent messages first, then lazily fetch older messages on scroll.
- Cache page boundaries and `hasMore` state per conversation.
- Keep a local cursor or `pageToken` in conversation metadata for efficient history retrieval.

### Offline State Handling
- Use IndexedDB as the offline source of truth for messages.
- When offline:
  - allow viewing cached conversation history
  - queue outbound messages as pending items in IndexedDB
  - mark items as offline/pending in UI
- On reconnect:
  - sync queued messages to the server
  - reconcile server state with local pending items

### Local Storage Quota Management
- Limit Local Storage usage to very small state items and avoid storing full messages there.
- Rely on IndexedDB for heavy payloads to avoid hitting ~5MB browser quota.
- Use compression or truncated previews for large static metadata if needed.

### Optimistic UI Updates and Performance Enhancements
- Use optimistic updates for outgoing messages:
  - display new messages immediately in the UI with a `pending` state
  - persist them locally as soon as the user sends them
  - update status after server acknowledgement
- Batch writes to IndexedDB for multi-message updates rather than one write per message where possible.
- Cache response metadata for system instruction loads to avoid repeated key lookups.

### Additional Pro Recommendations
- Add a versioned cache invalidation strategy for both client and server caches.
  - e.g. `messageCacheVersion` or `systemInstructionVersion` markers.
- Consider a lightweight in-memory cache for active conversation data in the app shell, with fallback to IndexedDB.
- Store conversation scroll position and last-read pointer in local state so the UI resumes exactly where the user left off.
- Keep user-visible latency low by prioritizing local cache reads first, then server refresh in the background.

## Summary
- IndexedDB is the preferred client-side store for chat messages and larger cached metadata.
- Local Storage remains useful for pointers, small flags, and active UI state markers.
- Redis should store system instructions in a single well-known key plus optional versioned metadata.
- Invalidate caches on explicit updates, TTL expiration, logout, and schema migrations.
- Architect the UI to preserve static panel components and only swap message bubble content on conversation change.
- Address cross-tab sync, offline mode, pagination, and optimistic updates as part of a robust state management design.
