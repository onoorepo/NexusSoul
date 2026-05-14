# 🏗️ System Architecture: NexusSoul

## 1. High-Level Design Patterns
NexusSoul follows the **Action-Service-Agent** pattern, ensuring strict separation of concerns and maximum modularity.

### 🧩 Core Components
- **Webhook Controller:** The entry point. Receives raw JSON from WAHA and validates the payload.
- **Message Router (Action):** The central brain. It identifies the contact, checks the active mode (Auto/Manual/etc.), and dispatches to the appropriate logic.
- **NexusAgent (AI Core):** A stateful wrapper around Gemini. It manages the conversation context and executes "Reason and Act" (ReAct) loops.
- **VectorService:** Manages semantic embeddings and similarity searches in Pinecone.
- **WhatsAppService:** Abstracted layer for sending messages, media, and location via WAHA. Handles phone normalization and LID (Device ID) routing.
- **AgentTask (Autonomous):** Standalone missions executed by the agent outside of conversation context (e.g., system diagnostics, data analysis).

## 2. The Message Lifecycle
1. **Receive:** WAHA sends a POST request to `/api/webhook/whatsapp`.
2. **Route:** `MessageRouterAction` looks up the contact in MySQL.
3. **Retrieve:** `VectorService` fetches relevant long-term memory from Pinecone based on the message content.
4. **Reason:** `NexusAgent` combines current chat history + Pinecone context + System Prompt.
5. **Act:** If in `Auto-Pilot`, it sends the response. If in `Gatekeeper`, it creates an `ApprovalRequest`.
6. **Log:** All steps are logged to MySQL for auditing and Shadow Mode learning.

## 3. Tech Stack Deep Dive
- **Framework:** Laravel 12.0 (with PHP 8.2+).
- **Communication:** WAHA (WhatsApp HTTP API) - Running as a sidecar Docker container.
- **Queue System:** Laravel Horizon (Redis-backed) for background agent tasks and memory syncing.
- **Memory:** 
    - **Relational:** MySQL (Contacts, Conversations, Settings, Gemini Key Pool).
    - **Vector:** Pinecone (Semantic knowledge, Brand guidelines, User preferences).
    - **Real-time:** Pusher/Echo for instant UI updates and system telemetry.

## 4. Deployment Constraints
- **Subdirectory:** Hosted under `/ns/`. All routing and assets are optimized for subdirectory base paths via `.htaccess` and CSRF meta-tag injection.
- **SSL/TLS:** Forced HTTPS for all WebSocket and API communications.

## 4. Data Flow Diagram (Conceptual)
```mermaid
graph TD
    A[WhatsApp User] -->|Message| B(WAHA Instance)
    B -->|Webhook| C[Laravel Controller]
    C --> D{Message Router}
    D -->|Manual| E[Stop / Admin Manual]
    D -->|Auto/Copilot| F[NexusAgent]
    F -->|Query| G[Pinecone Vector DB]
    G -->|Context| F
    F -->|Response| H[WhatsApp Service]
    H -->|API Call| B
    B -->|Message| A
```

## 5. Scalability & Resilience
- **Event-Driven:** Uses Laravel Events/Listeners for non-blocking operations (e.g., syncing memory).
- **Fallbacks:** If Gemini fails, the system defaults to a "Manual" notification to the admin.
- **Rate Limiting:** Implemented at the Webhook level to prevent spam attacks.
