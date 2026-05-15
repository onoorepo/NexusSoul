# 📂 File Structure Map: NexusSoul

A comprehensive guide to the project's directory structure and core logic locations.

## 1. Core Application (`/app`)

### 🧠 `app/Ai`
- **`Agents/NexusAgent.php`**: The primary AI agent logic and prompt orchestration.
- **`Tools/NexusToolbox.php`**: 8 function tools for agent capabilities (search_contact, get_contact_profile, send_whatsapp, search_memories, set_engagement_mode, cross_reference_missions, contact_hub_query, contact_hub_update, contact_hub_memorize).

### 🎬 `app/Actions`
- **`MessageRouterAction.php`**: The central dispatcher for incoming WhatsApp messages.
- **`Contacts/FetchCompleteProfile.php`**: Aggregates contact + rules + notes + fields + tags + memories.
- **`Contacts/UpsertMemory.php`**: Embeds text → Pinecone vector.
- **`Contacts/ForgetMemory.php`**: Deletes vector memory.
- **`Contacts/SyncTags.php`**: Tag management.
- **`Contacts/ToggleRule.php`**: Rule activation/deactivation.
- **`Contacts/UpdateContactAttribute.php`**: Atomic field update with cache invalidation.
- **`Contacts/UpdateRulePriority.php`**: Rule reordering.

### 🛠 `app/Services`
- **`AiHubOrchestratorService.php`**: Central AI orchestration; multi-provider fallback chains, circuit breaker, caching, audit logging.
- **`AiRetryService.php`**: Exponential backoff, multi-provider fallback on transient errors (uses AiHubOrchestratorService).
- **`AiPromptBuilder.php`**: Dynamic assembly of System Instructions and RAG context.
- **`AiCacheManager.php`**: Redis-optimized caching layer for AI responses.
- **`AiAuditLogger.php`**: Comprehensive audit trail for all AI requests.
- **`AiModelSyncService.php`**: Syncs provider model lists to database.
- **`VectorService.php`**: Interface for embeddings (via AiHubOrchestratorService) and Pinecone Search/Upsert.
- **`ContactHubService.php`**: Orchestrator; delegates to 8 action classes.
- **`MemoryRetrieverService.php`**: Semantic memory retrieval from Pinecone.
- **`MissionRegistryService.php`**: Structured logging for agent tasks.
- **`ActionProgressService.php`**: Real-time progress tracking for Livewire.
- **`ActionTracker.php`**: Value object for tracked actions.
- **`WhatsAppService.php`**: Wrapper for WAHA API communications.

### 🤖 `app/Services/AiProviders` (15 Providers)
- **`BaseAiProvider.php`**: Abstract base with retry logic, HTTP handling, caching
- **`AiProviderInterface.php`**: Contract defining provider API (in `app/Contracts`)
- **`MultiKeyProviderDecorator.php`**: Key rotation wrapper for rate-limit protection
- **`CircuitBreaker.php`**: Failure tracking and circuit state management (Redis-backed)
- **Concrete Providers:** `GoogleGeminiProvider`, `OpenAiProvider`, `AnthropicProvider`, `GroqProvider`, `MistralProvider`, `OpenRouterProvider`, `CohereProvider`, `HuggingFaceProvider`, `CloudflareAiProvider`, `VercelAiProvider`, `OllamaProvider`, `NvidiaNimProvider`, `TogetherAiProvider`, `SiliconFlowProvider`, `ZhipuAiProvider`

### 🖥 `app/Livewire`
- **`Home.php`**: Dashboard with stats (contacts, chats, tasks, messages).
- **`ContactMatrix.php`**: Searchable/filterable contact list, inline editing, bulk mode updates.
- **`ContactProfile.php`**: Full profile: rules, notes, memories, extensions, engagement mode.
- **`ChatCockpit.php`**: Admin reply, copilot suggestion acceptance, manual sends.
- **`NexusWeb.php`**: Full-featured chat UI: batch ops, file upload, voice, scheduling, star, forward, code detection.
- **`NexusLive.php`**: Lightweight live chat with WAHA sync.
- **`AgentTaskCenter.php`**: Create/pause/resume/cancel/delete autonomous missions.
- **`MemoryManager.php`**: Create global/contact rules and semantic memories in Pinecone.
- **`SystemSettings.php`**: AI Model Hub management — providers, models, API keys, sync, monitoring.
- **`SystemMonitor.php`**: Redis, DB, WAHA, Pinecone, Pusher, AI health dashboard.
- **`ToolsDashboard.php`**: Recent tool executions, tool spec viewer.
- **`FooterStatus.php`**: Per-page AI Hub health indicators.
- **`Traits/HasAiMonitoring.php`**: AI Hub statistics and recent logs for monitoring tabs.
- **`Traits/TracksActionProgress.php`**: Trait for tracking action progress in Livewire components.

**Deprecated:**
- `GeminiManager.php` → Redirects to SystemSettings (AI Model Hub)

### 📦 `app/Models`
- `User.php` - Auth (Authenticatable)
- `Contact.php` - WhatsApp contact entity
- `Conversation.php` - Chat session
- `Message.php` - Message log
- `MessageAttachment.php` - File storage
- `MessageReaction.php` - Emoji reactions
- `ReadReceipt.php` - Read tracking
- `CopilotSuggestion.php` - AI suggestions
- `ApprovalRequest.php` - Gatekeeper drafts
- `ContactRule.php` - AI behavior rules
- `ContactNote.php` - Admin notes
- `ContactCustomField.php` - Extensible KV
- `ContactTag.php` - Categorization
- `AgentTask.php` - Background missions
- `AgentTaskStep.php` - Task step trace
- `MissionRegistry.php` - Audit log
- `ScheduledMessage.php` - Future sends
- `MemoryEmbeddingSync.php` - Vector↔MySQL sync

### 🤖 **AiModelHub Models** (New)
- `AiProvider.php` - Provider registry (Google Gemini, OpenAI, Anthropic, etc.)
- `AiModel.php` - Model catalog per provider
- `AiApiKey.php` - Encrypted API key storage with cooldown persistence
- `AiAuditLog.php` - Request/response audit trail with cost tracking
- `AiModelCapabilities.php` - Model feature metadata
- `AiResponse.php` - AI response DTO
- `AiError.php` - Error tracking

## 2. Infrastructure & Configuration

### ⚙️ `config/`
- **`app.php`**: Application configuration.
- **`auth.php`**: Authentication setup.
- **`broadcasting.php`**: Broadcasting/Pusher configuration.
- **`cache.php`**: Cache configuration (Redis-optimized).
- **`database.php`**: Database connections.
- **`filesystems.php`**: Filesystem disks.
- **`horizon.php`**: Horizon queue monitoring.
- **`livewire.php`**: Livewire component configuration.
- **`logging.php`**: Logging channels.
- **`mail.php`**: Mail configuration.
- **`queue.php`**: Queue configuration.
- **`reverb.php`**: Reverb broadcasting.
- **`session.php`**: Session configuration.
- **`services.php`**: Pinecone, WAHA, and other third-party service configuration.
- **`ai-hub.php`**: **AiModelHub configuration** — providers, API keys, fallback chains, circuit breaker, caching settings.

### 🗄 `database/`
- **`migrations/`**: Schema definitions (18 migration files).
- **`seeders/`**: Initial system data (DatabaseSeeder).

## 3. Routes

### 🌐 `routes/`
- **`api.php`**: Webhook endpoints and internal APIs.
- **`web.php`**: Livewire component routes.
- **`channels.php`**: Broadcasting channels.
- **`console.php`**: Artisan commands.

## 4. Console Commands

### 🎯 `app/Console/Commands/`
- **`AiHubSyncModels.php`**: Syncs model lists from all 15 providers to `ai_models` table (scheduled daily at 03:00).
- ~~`MigrateGeminiKeys.php`~~: One-time migration of legacy `gemini_api_keys` → `ai_api_keys` with encryption (**completed; file removed**).
- **`ProcessScheduledMessages.php`**: Processes queued scheduled messages.
- **`StartAutoSync.php`**: Starts automatic synchronization jobs.
- **`WhatsAppSyncCommand.php`**: Syncs WhatsApp messages.

**Scheduled Jobs** (in `app/Console/Kernel.php`):
- `AiHubSyncModels` — daily at 03:00
- `CleanupAiCache` — hourly
- `PruneAuditLogs` — weekly on Monday midnight

## 4. Frontend & Resources (`/resources`)
- **`css/app.css`**: Tailwind CSS with Cyberpunk-themed presets.
- **`js/`**: Laravel Echo / Pusher listeners for real-time AI updates.
- **`views/livewire/`**: Blade templates for all Livewire components.
- **`views/`**: Other Blade views (layouts, emails, etc.).

## 5. Documentation & Operations
- **`Docs/`**: Comprehensive documentation suite.
- **`tests/`**: Feature and unit tests.
- **`.env.example`**: Template for required environment variables.
- **`composer.json`**: Dependency map (Laravel 12, Pinecone SDK, etc.).
