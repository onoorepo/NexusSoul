# 🛠️ Environment Setup & Configuration

## 1. System Requirements
- **PHP:** 8.2+ (composer.json requires ^8.2, meaning >=8.2,<9.0)
- **Extensions:** `bcmath`, `curl`, `json`, `mbstring`, `openssl`, `xml`, `zip`, `pcntl` (for Horizon).
- **Database:** MySQL 8.0+ or PostgreSQL.
- **Cache/Queue:** Redis 6.2+.

## 2. Environment Variables (`.env`)

### **Project Core**
```bash
APP_NAME=NexusSoul
APP_ENV=local
APP_KEY=base64:... # Generated via 'php artisan key:generate'
APP_URL=https://your-domain.com
```

### **WhatsApp Integration (WAHA)**
| Variable | Description |
| :--- | :--- |
| `WHATSAPP_API_URL` | The URL of your WAHA instance (e.g., http://localhost:3000). |
| `WHATSAPP_API_KEY` | The secret key configured in WAHA. |
| `WHATSAPP_SESSION_ID`| The specific session to use (default: `default`). |

### **AI Core (Gemini)**
| Variable | Description |
| :--- | :--- |
| `GEMINI_API_KEY` | Your Google AI Studio API key. |

### **Vector Memory (Pinecone)**
| Variable | Description |
| :--- | :--- |
| `PINECONE_API_KEY` | Your Pinecone API key. |
| `PINECONE_ENVIRONMENT` | The region (e.g., `us-east-1-aws`). |
| `PINECONE_INDEX_NAME` | Name of your index (e.g., `nexussoul-memory`). |

## 3. Background Processing (Horizon)
NexusSoul relies heavily on background jobs for memory syncing and autonomous agents.

```bash
# Start Horizon
php artisan horizon

# (In Production) Use Supervisor to keep it running
# Example config provided in 14-DEPLOYMENT_GUIDE.md
```

## 4. Webhook Configuration
You must point your WAHA instance to your NexusSoul API:
- **Webhook URL:** `https://your-domain.com/api/webhook/whatsapp`
- **Events:** `message.upsert` or `message.any`.

## 5. First-Time Setup Commands
```bash
composer install
php artisan migrate
php artisan key:generate
php artisan db:seed # Optional: Setup default rules
npm install && npm run build
```
