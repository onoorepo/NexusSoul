# 🧠 AI Strategy: Intelligence & Memory

## 1. Model Selection & Multi-Provider Architecture

NexusSoul now uses **AiModelHub** — a multi-provider orchestration layer that intelligently routes requests across 15 AI providers based on cost, quality, and availability.

### **Primary Providers**

| Provider | Models | Purpose | Fallback Chain |
| :--- | :--- | :--- | :--- |
| **Google Gemini** | gemini-2.5-flash, gemini-1.5-flash | Default fast responses | `fast` chain |
| **OpenAI** | gpt-4o, gpt-4o-mini | High-quality reasoning | `quality` chain |
| **Anthropic** | claude-3-5-sonnet-20240620 | Complex task reasoning | `quality` chain |
| **Groq** | llama3-70b-8192, llama3-8b-8192 | Ultra-low latency | `fast` chain |
| **OpenRouter** | Various (access to 50+ models) | Cost-optimized routing | `budget` chain |

### **Fallback Chains**

The system uses 4 pre-configured fallback chains:

1. **`fast`** — Groq → OpenRouter → Google Gemini → OpenAI (prioritizes speed)
2. **`quality`** — OpenAI → Anthropic → Google Gemini → OpenRouter (prioritizes accuracy)
3. **`budget`** — Groq → Ollama → Mistral (lowest cost)
4. **`arabic`** — Ollama → Groq → Google Gemini (optimized for Arabic)

**Configuration:** [`config/ai-hub.php`](config/ai-hub.php:55)

---

## 2. Memory Architecture (RAG)

NexusSoul uses a **Retrieval-Augmented Generation (RAG)** approach to overcome the context limitations of standard LLMs.

### **Short-Term Memory (MySQL)**
- Last 10-20 messages of the current conversation.
- Provides immediate situational awareness.

### **Long-Term Memory (Pinecone)**
- Semantic search across historical conversations.
- Injection of "Brand Rules" and "User Facts" based on cosine similarity.
- **Retrieval Threshold:** 0.85 (Minimum similarity score to be injected).
- **Embedding Model:** `text-embedding-004` (Google Gemini) via AiModelHub

---

## 3. Fallback & Retry Strategy

AiModelHub implements **multi-layered resilience**:

1. **Circuit Breaker** — Per provider:model combination
   - 5 consecutive failures → open circuit (5-minute timeout)
   - Prevents hammering failing services
   - State persisted in Redis for cross-process coordination

2. **Key Rotation** — Multi-key per provider
   - Rate-limit (429) → 1-hour cooldown
   - Auth error (401) → key disabled permanently
   - Other errors → 30-second cooldown
   - State persisted in `ai_api_keys` database table

3. **Fallback Chains** — Automatic provider switching
   - If all models for a provider fail, moves to next provider in chain
   - Configured per use case (fast, quality, budget, arabic)

4. **Caching** — Redis-backed response cache
   - 4-hour TTL for identical prompts
   - Saves tokens and reduces latency
   - Size-limited to 10,000 entries

---

## 4. Shadow Learning (RLHF)

When an admin replies manually (Manual Mode), the system captures the message and asks the AI: *"The admin chose this response. Why is this better than your previous draft?"* The resulting insight is saved as a "Negative/Positive Constraint" in future prompts.

**Note:** Works with any provider via AiModelHub's unified interface.

---

## 5. Token Optimization

- **Dynamic Pruning:** System prompts are stripped of redundant rules for low-sensitivity contacts.
- **Conversation Summarization:** After 50 messages, the conversation is summarized by AI, pushed to Pinecone, and cleared from the active prompt window.
- **Model Selection:** Uses smaller/faster models for simple queries via fallback chains.

---

## 6. Monitoring & Audit

All AI requests are logged in `ai_audit_logs` with:
- Provider, model, and API key used
- Token counts (input/output)
- Latency and cost (micro-cents)
- Cache hit/miss status
- Error type and message

**Dashboard:** Access via **AI Model Hub** → **Monitoring** tab in settings.

