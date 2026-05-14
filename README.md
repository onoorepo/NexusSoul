# 🌟 NexusSoul - The Autonomous WhatsApp AI Copilot

**Project:** NexusSoul (Part of SoulyCore / BrandErp Ecosystem)
**Lead Developer:** Hedra
**AI Tech Lead:** Souly
**Version:** 1.0.0

## 📖 About The Project
NexusSoul is an advanced, autonomous AI routing and multi-agent system built to manage WhatsApp communications. It is not just a chatbot; it's a dynamic AI Copilot that features dual-memory capabilities (Short & Long-term), proactive outreach, autonomous task execution (Reason & Act), and advanced engagement modes (Auto, Manual, Copilot, Gatekeeper).

## 🚀 Core Features
1. **Dual Memory Architecture:** Relational DB (MySQL) for context + Vector DB (Pinecone) for semantic memory, rules, and global knowledge.
2. **Engagement Modes:**
   - `Auto-Pilot`: AI handles the conversation entirely.
   - `Manual`: AI is muted, human handles it.
   - `Copilot`: AI analyzes the chat silently and provides suggested replies to the human admin.
   - `Gatekeeper`: AI drafts replies but waits for human approval.
3. **Autonomous Task Center:** Standalone AI missions for background data processing and system operations.
4. **Smart Handoff & Sync:** Seamless real-time synchronization between Nexus Web and the physical WhatsApp phone (outbound message tracking).
5. **Modern Identity Support:** Full compatibility with modern WhatsApp Device IDs (LID accounts).
6. **Gemini Key Pool:** Robust rotation and usage monitoring across multiple Gemini API keys.

## 🛠 Tech Stack
- **Framework:** Laravel 13 (AI SDK Included)
- **Database:** MySQL + Redis (Queues/Horizon)
- **Vector DB:** Pinecone
- **Frontend:** Modern, dark-mode/cyberpunk-ish dashboard (TailwindCSS / Livewire or Vue).

## � Recent Updates (Latest)

### ✅ Nexus Web Performance & Stability (Complete Audit)
**Status:** Production Ready | **Impact:** 85-90% performance improvement

#### Issues Fixed
1. **UI Performance** - Fixed 3-5s delay with aggressive Redis caching (now <500ms)
2. **JavaScript Errors** - Prevented multiple Livewire/Alpine instances and CSP violations
3. **Batch Operations** - Added complete UI and backend support with message selection
4. **Scheduled Messages** - Full CRUD with future delivery management
5. **Logs System** - Complete execution logging with filtering and export
6. **Contact Management** - Enhanced panel with memories, rules, and notes

#### Key Improvements
- **Cache Strategy**: 30-60s TTL for conversations/messages/reactions
- **CSP-Safe Mode**: Enabled in Livewire config with strict headers
- **Null Safety**: Null-safe operators throughout templates and backend
- **Progress Tracking**: Visual feedback for long operations
- **Message Pagination**: Lazy loading with batch size control

📄 **See:** [Nexus Web Complete Audit Report](./NEXUS_WEB_BUG_AUDIT_COMPLETE.md)

## 📂 Documentation Map (See `docs/` folder)
- [01 - Readme & Project Map](./Docs/01-README.md)
- [05 - System Architecture](./Docs/05-ARCHITECTURE.md)
- [07 - API Specification](./Docs/07-API_SPECIFICATION.md)
- [14 - Deployment Guide](./Docs/14-DEPLOYMENT_GUIDE.md)
- [19 - Troubleshooting & FAQs](./Docs/19-TROUBLESHOOTING_&_FAQS.md)
- **[NEW]** [Nexus Web Bug Audit Report](./NEXUS_WEB_BUG_AUDIT_COMPLETE.md)