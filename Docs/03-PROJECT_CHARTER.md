# 📜 Project Charter: NexusSoul

## 1. Project Overview
**NexusSoul** is an AI-powered orchestration layer for WhatsApp. It serves as an autonomous agent that manages incoming communication, categorizes leads, executes background tasks, and assists human admins via a sophisticated dashboard.

## 2. Project Scope

### ✅ In-Scope (Phase 1-3)
- **Multi-Mode Engagement:** Auto-Pilot, Copilot, Manual, and Gatekeeper modes.
- **Dual-Memory System:** MySQL for structured data; Pinecone for unstructured semantic memory.
- **Autonomous Tools:** Web searching, contact scraping, and proactive messaging capabilities.
- **Admin Dashboard:** Livewire-powered cockpit for real-time monitoring and mode toggling.
- [x] **Nexus Web Unified Interface:** A real-time, AI-integrated WhatsApp Web clone for human-in-the-loop management.
- **Sentiment Analysis:** Automatic detection of user frustration for human handoff.

### ❌ Out-of-Scope (Current Phase)
- **Voice-to-Voice Calls:** Direct phone call handling.
- **Multi-Platform Support:** (Telegram, Instagram) - Reserved for future expansion.
- **Payment Processing:** Direct checkout via WhatsApp (Integration planned for later).

## 3. Key Stakeholders
- **Product Owner:** Hedra
- **AI Lead:** Souly
- **Infrastructure:** Webmin / VPS Management Team

## 4. Success Criteria
1. **Response Accuracy:** >90% of AI responses should require no human correction in Auto-Pilot mode.
2. **System Latency:** End-to-end processing (Webhook arrival to AI response) under 5 seconds.
3. **Memory Retrieval:** Successful injection of relevant historical context in 95% of queries.

## 5. Constraints & Assumptions
- **Constraint:** Dependent on WAHA API stability and WhatsApp's TOS.
- **Assumption:** Admins will regularly review "Shadow Mode" logs to improve system prompts.
- **Constraint:** Pinecone and Gemini API rate limits must be monitored.
