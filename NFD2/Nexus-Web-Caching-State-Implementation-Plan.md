# Nexus Web Caching and State Implementation Plan

## Overview
This implementation plan expands the architecture into actionable technical direction. Each step includes detailed instructions, technology guidance, and implementation considerations for frontend, backend, and QA teams. No code is included, only implementation logic, workflows, and execution details.

---

## Step 1: Define Data Models and Cache Schema

### Task 1.1: Catalog client-side state requirements
- Analyze current conversation lifecycle and message flow in Nexus Web.
- Create a state inventory document covering:
  - conversation list state
  - selected conversation context
  - message thread state
  - message draft and selection state
  - offline queue state
- Capture all message statuses required by the app: `pending`, `sent`, `delivered`, `read`, `failed`, `edited`, `deleted`.
- Capture metadata items that are infrequently updated and suitable for local caching:
  - app feature flags
  - user settings
  - system configuration references
  - static help texts and labels

### Task 1.2: Define IndexedDB schema for chat messages
- Create a schema document that includes object stores and index definitions.
- `messages` object store:
  - primary key: `messageId`
  - fields: `conversationId`, `messageId`, `createdAt`, `updatedAt`, `sender`, `role`, `content`, `status`, `metadata`, `attachments`, `localStatus`
  - indexes:
    - `conversationId_createdAt` for sorted timeline queries
    - `conversationId_messageId` for deduplication and updates
    - `conversationId_status` for retrieving pending/offline messages
- `conversationMetadata` object store:
  - primary key: `conversationId`
  - fields: `conversationId`, `title`, `lastMessagePreview`, `lastUpdatedAt`, `unreadCount`, `scrollPosition`, `draftText`, `pageCursor`, `hasMoreOlderMessages`
- `staticInfo` or `appMetadata` object store:
  - primary key: `key`
  - fields: `value`, `version`, `updatedAt`, `source`
- Document how the schema version increments when adding or changing stores or indexes.

### Task 1.3: Define Local Storage usage scope
- Limit Local Storage to lightweight, synchronous browser state only.
- Define exact key names and usage patterns:
  - `nexus_activeConversationId`
  - `nexus_lastSyncTimestamp:
  - `nexus_uiMode`
  - `nexus_featureFlags`
  - `nexus_locale`
- Document the constraint that Local Storage is never used for full messages or large payloads.
- Add guidance that Local Storage entries are primarily pointers to IndexedDB resources.

### Task 1.4: Define Redis cache schema for system instructions
- Document canonical Redis key definitions and lookup behavior.
- Primary key:
  - `nexus:system_instructions:current`
- Supporting keys:
  - `nexus:system_instructions:version`
  - `nexus:system_instructions:last_updated`
  - `nexus:system_instructions:etag`
- Cached payload shape:
  - `instructionId`
  - `text`
  - `metadata` (author, environment, active flag)
  - `version`
  - `updatedAt`
- State whether the implementation should use a JSON string or a Redis hash based on application stack capabilities.
- Document the expected contracts for consumers: the cached object should be self-contained and include validation fields.

---

## Step 2: Build Client-Side Caching Workflows

### Task 2.1: Message persistence workflow
- Define the end-to-end flow from UI event to IndexedDB write:
  - user sends a message
  - create local message record with `status: pending`
  - write message to `messages` store
  - render optimistic UI immediately
  - send network request in background
  - update record on acknowledgement or failure
- Define separate inbound message flow:
  - receive message from server or websocket
  - deduplicate against existing `messageId`
  - write or update record with latest `status`
  - refresh conversation summary metadata
- Document constraints:
  - use batch writes wherever possible for message bursts
  - avoid saving duplicate records for the same `messageId`
  - ensure all writes are strongly ordered by `createdAt` and `updatedAt`

### Task 2.2: Conversation metadata persistence workflow
- Define the trigger points for metadata updates:
  - new message received
  - message status changes
  - conversation moved or renamed
- Implementation guidance:
  - update `conversationMetadata` independently of the full message store
  - populate preview text using the last message and truncated content
  - update `lastUpdatedAt` after every relevant event
- Document how this metadata feeds the conversation list and search previews without needing the full thread.

### Task 2.3: Static info and app metadata workflow
- Define technical refresh rules:
  - on app startup, load `staticInfo` from IndexedDB
  - validate version or timestamp to decide if a remote refresh is required
  - refresh from network on explicit request or stale metadata
- Document cache lifetime policy for static info:
  - optional TTL for non-critical metadata
  - explicit invalidation for admin-controlled config changes
- Include guidance on storing schema version in `staticInfo` to support future migrations.

### Task 2.4: Client-side invalidation and cleanup workflow
- Define logout and privacy cleanup behavior:
  - clear `messages` and `conversationMetadata` stores if required by privacy policy
  - optionally keep `staticInfo` if it is non-user-specific
- Define explicit reset or cache-clear actions:
  - user-initiated cache flush
  - app upgrade requiring schema reset
  - corruption detection / recovery path
- Document migration guidance:
  - open IndexedDB with a versioned upgrade callback
  - preserve data where possible and run transformations when upgrading object stores

---

## Step 3: Build Server-Side Redis Caching Workflows

### Task 3.1: Load path for system instructions
- Define the server-side retrieval sequence:
  1. check Redis key `nexus:system_instructions:current`
  2. if present, validate metadata/version
  3. if absent or stale, load from database
  4. repopulate Redis and return value
- Document the request contract for backend services:
  - cached data should be returned quickly
  - fallback to DB should be reliable and traceable
- Ensure there is a strong cache-write path after a DB load, including metrics logging.

### Task 3.2: Invalidation triggers and update path
- Define explicit invalidation triggers:
  - admin changes system instructions in the CMS or admin UI
  - deployment or configuration refresh occurs
  - a manual cache-bust event is issued
- Technical instructions:
  - trigger Redis set/replace on update rather than delayed delete
  - update `version`, `last_updated`, and `etag` atomically if using hash or multi commands
  - publish a service bus or event if other backend instances need immediate invalidation awareness
- Document fallback behavior for stale data:
  - compare DB version/etag against Redis metadata
  - if mismatch, force refresh before returning

### Task 3.3: TTL and refresh strategy
- Establish whether Redis uses TTL or explicit invalidation based on stability:
  - stable instructions: no TTL, explicit invalidation only
  - semi-dynamic instructions: long TTL + explicit invalidation
- Define TTL values and refresh points:
  - e.g. TTL 15 minutes for moderate stability
  - refresh on admin update or periodic background worker if needed
- Document the monitor behavior for expired Redis keys and fallback load patterns.

---

## Step 4: UI Architecture and Component State Plan

### Task 4.1: Define UI component responsibilities
- Build a persistent UI shell with these responsibilities:
  - global app header and navigation
  - conversation list/sidebar
  - message panel container
  - common action buttons and toolbars
- Identify dynamic child components that can be swapped inside the message panel:
  - message bubble list
  - composer/draft area
  - message action menu
- Document the principle: keep the shell mounted and fluid; only replace the message content viewport.

### Task 4.2: Component state management strategy
- Define global state boundaries:
  - app session state
  - active user profile
  - current route/conversation identifier
  - global UI preferences
- Define per-conversation cached state:
  - message thread data
  - pagination cursor
  - scroll offset
  - draft text and unsent edits
- Technical instructions:
  - store only conversation metadata in memory for the sidebar and list preview
  - lazily hydrate full thread state from IndexedDB when opening a conversation
  - keep `Message Panel` component alive and update its internal thread collection instead of unmounting it
- Recommend using a state manager or context provider to isolate static shell state from conversation-specific state.

### Task 4.3: Render/update optimization strategy
- Document the DOM update workflow for a conversation switch:
  1. set `activeConversationId`
  2. load cached message bubble payloads from memory or IndexedDB
  3. update only the message bubble list component
  4. preserve message panel controls and toolbar state
- Define keyed rendering rules:
  - each message bubble has stable key `messageId`
  - use incremental diffing when message thread changes
- Document scroll handling:
  - restore saved scroll position when returning to a conversation
  - optionally autoscroll on new incoming messages only when user is at the bottom
- Include UI performance guardrails:
  - avoid re-rendering entire message panel chrome
  - keep static buttons and headers decoupled from message list state

---

## Step 5: Sync, Offline, and Cross-Tab Coordination

### Task 5.1: Offline queueing and reconcile workflow
- Define offline persistence steps:
  - when network is unavailable, still allow message creation
  - store outgoing messages locally with `status: offline` or `pending`
  - preserve pending state in IndexedDB for later reconciliation
- Define reconnect flow:
  - detect restored connectivity
  - replay queued messages in order
  - update local message records based on server acknowledgements
  - resolve duplicates and collisions using `messageId` and timestamps
- Document UI state behavior:
  - show offline indicator and queue counters
  - allow retry or cancel actions for failed offline messages

### Task 5.2: Cross-tab synchronization strategy
- Choose a sync mechanism and define its contract:
  - `BroadcastChannel` for modern browsers
  - `window.storage` event as fallback
- Define event payloads and handlers:
  - conversation selected
  - new message appended
  - message status updated
  - user logged out
  - cache refresh requested
- Technical instructions:
  - broadcast lightweight events only, not full message payloads
  - use timestamps and version markers to decide whether a tab applies an update
  - prevent infinite loops by marking local-generated events and ignoring them on echo

### Task 5.3: Pagination and lazy loading strategy
- Document page-based and incremental loading rules:
  - initial load: latest N messages for the active conversation
  - older messages loaded on scroll or explicit "load more"
  - use a conversation cursor (`createdAt`, `messageId`) to fetch previous pages
- Define cache state for pagination:
  - `hasMoreOlderMessages`
  - `lastLoadedBoundary`
  - `pageCursor`
- Implementation details:
  - load from IndexedDB first, then optionally refresh missing pages from server
  - cache older pages locally to avoid repeated network fetches
  - maintain a fast path for the latest messages while older history is paged in lazily

---

## Step 6: Performance & UX Enhancements

### Task 6.1: Optimistic UI update strategy
- Document the optimistic update pattern:
  - render outgoing messages immediately in the thread
  - mark them visually as `sending` or `pending`
  - persist them locally before the network response returns
  - update or replace status based on server acknowledgement or failure
- Define error recovery behavior:
  - allow retry after failure
  - keep failed items visible and editable
  - remove stale optimistic items if the server rejects them permanently

### Task 6.2: Cache warmup and prefetch strategy
- Define when to warm/cache data:
  - on app launch, preload conversation metadata and recent threads for the top N active conversations
  - on conversation hover or preview, prefetch adjacent conversation summaries and last message headers
  - on idle time, refresh static metadata and system instructions in the background
- Document heuristics:
  - avoid aggressive prefetch on slow or metered networks
  - prioritize active conversations and the current user session
  - use browser visibility state to pause background refresh when the tab is hidden

### Task 6.3: Local Storage quota safety tasks
- Perform a Local Storage audit:
  - identify all current keys and approximate payload sizes
  - remove any stored message content or large JSON blobs
- Define fallback and rescue behavior:
  - if Local Storage write fails, log the issue and fall back to IndexedDB where possible
  - keep a small quota budget for only the most important synchronous pointers
- Include guidance that repository-level metadata and large caches belong in IndexedDB, not Local Storage.

---

## Step 7: Validation, Monitoring, and Rollout

### Task 7.1: Define validation criteria
- Document objective metrics for success:
  - client cache hit ratio
  - time to display conversation after switch
  - message send latency with optimistic updates
  - Redis hit rate for system instructions
- Define QA scenarios:
  - conversation switch with cached and uncached histories
  - offline message creation and reconnect reconciliation
  - cross-tab message sync and selection sync
  - system instruction update and cache invalidation
- Define acceptance criteria:
  - message panel remains mounted during conversation switches
  - only message bubble list is refreshed
  - system instructions are served from Redis except when invalidated

### Task 7.2: Monitoring and observability
- Backend metrics:
  - Redis hits, misses, and TTL expirations for system instruction keys
  - DB fallback loads and update latencies
  - cache invalidation events and version mismatches
- Client metrics and logs:
  - IndexedDB read/write failure rates
  - cache load time for conversation history
  - sync queue length and reconcile success/failure
  - offline/online state transitions
- Define alert conditions:
  - sudden drop in Redis hit ratio
  - IndexedDB failures exceeding acceptable thresholds
  - repeated cache stale refreshes or version mismatch events

### Task 7.3: Rollout and migration plan
- Deployment guidance:
  - deploy backend Redis caching before frontend consumption if possible
  - ensure DB-to-Redis update hooks are in place before releasing changes that depend on cached instructions
- Migration and rollback:
  - use feature flags or phased rollout for client-side IndexedDB/ cache logic
  - if issues occur, revert to server-only fetch path while debugging client cache behavior
  - define rollback conditions for backend Redis invalidation or DB fallback regressions
- Support communication:
  - document expected user-facing differences during rollout, such as faster conversation switches and offline queues
  - provide troubleshooting steps for clearing client cache if needed

---

## Execution Notes
- Assign tasks into frontend, backend, and QA workstreams with clear dependencies.
- Use the implementation plan to create tickets that include:
  - technical review of existing state management and caching integration points
  - design of IndexedDB schema and upgrade paths
  - implementation of Redis caching and invalidation endpoints
  - UI shell update to keep Message Panel mounted
  - test cases for offline, cross-tab sync, and cache recovery
- Ensure the final implementation includes monitoring and rollback measures before wide release.
