# 🌟 NexusSoul - The Autonomous WhatsApp AI Copilot

![NexusSoul Banner](https://img.shields.io/badge/NexusSoul-v2.0-blueviolet?style=for-the-badge)
![Laravel 12](https://img.shields.io/badge/Laravel-12.0-FF2D20?style=for-the-badge&logo=laravel)
![Gemini 1.5](https://img.shields.io/badge/Gemini-1.5_Flash-4285F4?style=for-the-badge&logo=google)
![Pinecone](https://img.shields.io/badge/Pinecone-Vector_DB-243342?style=for-the-badge)

**NexusSoul v2.0** - A high-performance, autonomous AI routing and multi-agent system designed to transform WhatsApp into a dynamic business operation hub. Features advanced task engine, contact intelligence profiles, and intelligent quota management.

---

## 🚀 Quick Start

### 1. Prerequisites
- PHP 8.4+
- MySQL 8.0+
- Redis (for Queues + Caching)
- [WAHA (WhatsApp HTTP API)](https://waha.dev/) v3+
- Google Gemini API Key (multiple keys recommended)
- Pinecone Vector DB account
- **Hosting:** Subdirectory support (/ns/) with Apache/Nginx routing

### 2. Installation
```bash
# Clone the repository
git clone https://github.com/your-repo/nexussoul.git
cd nexussoul

# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Run all migrations
php artisan migrate

# Seed initial data (optional)
php artisan db:seed

# Start queue worker
php artisan horizon
```

### 3. Core Commands
- **Start Dev Server:** `npm run dev`
- **Horizon Dashboard:** `php artisan horizon` (visit http://localhost:8000/horizon)
- **Tinker Shell:** `php artisan tinker`
- **Test Webhooks:** `php artisan webhook:test`
- **System Status:** `php artisan nexussoul:status`

---

## 📚 Complete Documentation

### Strategic & Vision
- [02-VISION.md](./02-VISION.md) - Business goals and digital twin concept
- [03-PROJECT_CHARTER.md](./03-PROJECT_CHARTER.md) - Scope and constraints
- [04-ROADMAP.md](./04-ROADMAP.md) - Development phases and milestones

### Technical Architecture
- [05-ARCHITECTURE.md](./05-ARCHITECTURE.md) - Design patterns and data flow
- [06-DATABASE_SCHEMA.md](./06-DATABASE_SCHEMA.md) - Complete data model
- [07-API_SPECIFICATION.md](./07-API_SPECIFICATION.md) - API endpoints and webhooks
- [08-FILE_STRUCTURE.md](./08-FILE_STRUCTURE.md) - Codebase organization

### AI & Automation
- [09-AI_STRATEGY.md](./09-AI_STRATEGY.md) - LLM selection and strategy
- [10-PROMPT_ENGINEERING.md](./10-PROMPT_ENGINEERING.md) - System instructions
- [11-VECTOR_MEMORY_MAP.md](./11-VECTOR_MEMORY_MAP.md) - Semantic memory logic
- **[21-GEMINI_API_KEY_MANAGEMENT.md](./21-GEMINI_API_KEY_MANAGEMENT.md)** - API key pool & quota (NEW)
- **[22-AGENT_TASK_ENGINE.md](./22-AGENT_TASK_ENGINE.md)** - Autonomous task execution (NEW)
- **[23-CONTACT_INTELLIGENCE_SYSTEM.md](./23-CONTACT_INTELLIGENCE_SYSTEM.md)** - Contact profiles (NEW)
- **[24-VECTOR_EMBEDDINGS_STRATEGY.md](./24-VECTOR_EMBEDDINGS_STRATEGY.md)** - Vector DB optimization (NEW)

### Operations & Infrastructure
- [12-ENVIRONMENT_SETUP.md](./12-ENVIRONMENT_SETUP.md) - Configuration guide
- [13-SECURITY_PROTOCOL.md](./13-SECURITY_PROTOCOL.md) - Security best practices
- [14-DEPLOYMENT_GUIDE.md](./14-DEPLOYMENT_GUIDE.md) - Production deployment
- **[25-MONITORING_&_LOGGING.md](./25-MONITORING_&_LOGGING.md)** - Observability (NEW)
- **[26-PERFORMANCE_OPTIMIZATION.md](./26-PERFORMANCE_OPTIMIZATION.md)** - Optimization techniques (NEW)
- **[27-RATE_LIMITING_&_QUOTAS.md](./27-RATE_LIMITING_&_QUOTAS.md)** - Rate limiting (NEW)
- **[34-DATABASE_BACKUP_&_RECOVERY.md](./34-DATABASE_BACKUP_&_RECOVERY.md)** - Backup strategy (NEW)

### Integration & APIs
- **[28-API_ERROR_HANDLING.md](./28-API_ERROR_HANDLING.md)** - Error handling patterns (NEW)
- **[39-WAHA_INTEGRATION_DETAILS.md](./39-WAHA_INTEGRATION_DETAILS.md)** - WhatsApp integration (NEW)

### Development & Testing
- [15-USER_FLOWS.md](./15-USER_FLOWS.md) - Message flow diagrams
- [16-TESTING_GUIDE.md](./16-TESTING_GUIDE.md) - QA and debugging
- [20-CONTRIBUTING_GUIDE.md](./20-CONTRIBUTING_GUIDE.md) - Development guidelines

### UI & User Experience
- [17-UI_STYLE_GUIDE.md](./17-UI_STYLE_GUIDE.md) - Design system
- [18-BUSINESS_LOGIC_RULES.md](./18-BUSINESS_LOGIC_RULES.md) - Business rules

### Support & Maintenance
- [19-TROUBLESHOOTING_&_FAQS.md](./19-TROUBLESHOOTING_&_FAQS.md) - Common issues

---

## ✨ Key Features (v2.0)

### 🤖 Advanced AI Engine
- **Multi-key API Management**: Automatic failover and quota rotation
- **Persistent Task Engine**: Resume from interruptions, step-by-step execution
- **Context Injection**: Rules, notes, and memories automatically included

### 👥 Contact Intelligence
- **Unified Profiles**: Rules, notes, tags, custom fields, and vector memories
- **Behavioral Rules**: Contact-specific AI behavior guidelines
- **Memory Management**: Semantic memories with decay scoring

### 📊 Enterprise Features
- **Task Monitoring**: Real-time progress tracking and mission registry
- **Vector Search**: Pinecone-powered semantic retrieval
- **Rate Limiting**: Multi-layer quota management
- **Observability**: Prometheus metrics, Grafana dashboards, ELK logs

---

## 🛠 Tech Stack
| Component | Technology | Version |
| :--- | :--- | :--- |
| **Backend** | Laravel | 12.0 |
| **Language** | PHP | 8.4+ |
| **Database** | MySQL | 8.0+ |
| **Cache/Queue** | Redis | 7.0+ |
| **AI Engine** | Google Gemini | 1.5 Flash / 2.0 Flash |
| **Vector DB** | Pinecone | Latest |
| **WhatsApp API** | WAHA | v3.0+ |
| **Real-time** | Laravel Echo + Pusher | Latest |
| **Task Queue** | Laravel Horizon | Latest |
| **Frontend** | Livewire + Tailwind | Latest |

---

## 📊 System Status

### Database Tables: 16+ core entities
- Contacts, Conversations, Messages
- Agent Tasks, Task Steps, Mission Registry
- Contact Rules, Notes, Tags, Custom Fields
- Gemini API Keys, Gemini Operation Logs
- Memory Embeddings Sync

### API Endpoints: 50+ endpoints
- Webhook receivers (WAHA)
- Contact management
- Task control API
- Health checks
- Metrics export

### Monitoring
- Real-time Livewire dashboards
- Prometheus metrics export
- ELK log aggregation
- Slack/Email alerting

---

## 🚦 Current Status (May 2026)

- ✅ Core infrastructure complete
- ✅ Gemini key pool management operational
- ✅ Task engine with step persistence
- ✅ Contact intelligence profiles
- ✅ Vector embeddings strategy
- ⚠️ Quota management (requires key rotation)
- 📋 Production deployment in progress

---

## 📞 Support & Contact
**System Architect:** Souly Core Team  
**Documentation:** [Full docs in /Docs folder](./)
