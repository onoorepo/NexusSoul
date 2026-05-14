# NexusSoul - Detailed Execution Plan & Tasks

This document contains the step-by-step implementation phases. Update the checkboxes `[ ]` to `[x]` as tasks are completed.

## Phase 1: Foundation & Infrastructure 🏗️
- [ ] **Task 1.1:** Install Laravel 13 with built-in AI SDK and necessary dependencies (Redis, Pinecone SDK).
- [ ] **Task 1.2:** Configure `.env` (DB, Redis, WhatsApp API Webhook URL, Pinecone API keys, LLM API keys).
- [ ] **Task 1.3:** Setup Laravel Horizon for background job monitoring.
- [ ] **Task 1.4:** Create the Webhook Controller `WhatsAppWebhookController` to receive incoming messages.
- [ ] **Task 1.5:** Create the Outbound Service `WhatsAppOutboundService` to send messages using Hedra's existing API.

## Phase 2: Database & Models Architecture 🗄️
- [ ] **Task 2.1:** Create migrations for `users`, `contacts`, `conversations`, and `messages`.
- [ ] **Task 2.2:** Add `engagement_mode` to `contacts` and `current_mode` to `conversations`.
- [ ] **Task 2.3:** Create migrations for `approval_requests`, `agent_tasks`, and `copilot_suggestions`.
- [ ] **Task 2.4:** Create migration for `memory_embeddings_sync`.
- [ ] **Task 2.5:** Generate Eloquent Models with proper relationships and fillable properties.

## Phase 3: The Memory Engine (Dual Memory) 🧠
-[ ] **Task 3.1:** Implement `PineconeService` to handle upserting and similarity search.
- [ ] **Task 3.2:** Create an Observer/Event on the `messages` and `contacts` models to update MySQL.
- [ ] **Task 3.3:** Build a background Job `SyncToVectorDB` that summarizes completed conversations and pushes data to Pinecone.
- [ ] **Task 3.4:** Create the Prompt Builder that injects relevant Pinecone context into the LLM system prompt.

## Phase 4: Engagement Modes & Copilot Logic 🚦
- [ ] **Task 4.1:** Create the `MessageRouterAction`. When a message arrives, it checks the `engagement_mode` of the contact/conversation.
- [ ] **Task 4.2:** Implement `Auto-Pilot` logic (Pass to AI -> Send to WhatsApp).
- [ ] **Task 4.3:** Implement `Copilot` logic (Pass to AI -> Generate 3 options -> Save to `copilot_suggestions` -> Send via Websockets/Pusher to UI).
- [ ] **Task 4.4:** Implement `Gatekeeper` logic (Pass to AI -> Save to `approval_requests` -> Notify UI).
- [ ] **Task 4.5:** Implement `Smart Handoff` (Sentiment analysis check before Auto-Pilot replies).

## Phase 5: Autonomous Multi-Step Agent (The Core) 🤖
- [ ] **Task 5.1:** Register Laravel AI SDK Agent class (`NexusAgent`).
- [ ] **Task 5.2:** Build `WebSearchTool` and register it with the Agent.
- [ ] **Task 5.3:** Build `ContactScraperTool` and register it with the Agent.
- [ ] **Task 5.4:** Build `ProactiveMessagingTool` and register it.
- [ ] **Task 5.5:** Create the `ExecuteAgentTaskJob` to run these complex tasks in the background and log execution steps.

## Phase 6: UI/UX Dashboard (Command Center) 🖥️
- [ ] **Task 6.1:** Build the Global Kill-Switch & Mode Toggler in the header.
- [ ] **Task 6.2:** Build the `Contacts Matrix` page to manage contacts and their engagement modes.
- [ ] **Task 6.3:** Build the `Live Copilot Cockpit` (Split screen: WhatsApp chat on left, AI analysis & suggestions on right).
- [ ] **Task 6.4:** Build the `Agent Forge & Memory Center` to manually add rules to Pinecone.

## Phase 7: Advanced Modules 🚀
- [ ] **Task 7.1:** Implement the "Private Command Channel" (Control NexusSoul via WhatsApp from Hedra's personal number).
- [ ] **Task 7.2:** Implement "Shadow Mode" (Background job that compares Hedra's manual replies with AI expectations and logs feedback).
### Phase 3 & 4 Update (2026-05-11)
- **Vector Knowledge Manager (Memory)**: Completed. Admins can manually add context to Pinecone.
- **System Monitor**: Completed. Integrated real-time tracking of Database, Redis, Queues, CPU.
- **Livewire Consolidation**: Completed. All views moved to `resources/views/livewire`.
- **System Settings Injection**: Completed. `AiPromptBuilder` and `NexusAgent` now dynamically read settings from Cache.
