# 🗄️ Database Schema & Data Dictionary

## 1. Overview
NexusSoul uses a relational MySQL database for structured data management and a Pinecone vector index for semantic memory.

## 2. Core Tables

### 📱 `contacts`
Stores information about WhatsApp users.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `phone_number` | String (Unique) | WhatsApp ID (e.g., 20123456789). |
| `name` | String | User-defined name or WhatsApp push name. |
| `sensitivity_level` | Enum | `low`, `medium`, `high` (affects AI tone). |
| `engagement_mode` | Enum | `auto`, `manual`, `copilot`, `gatekeeper`. |
| `metadata` | JSON | Custom attributes (tags, interests). |

### 💬 `conversations`
Active interaction sessions.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `contact_id` | ForeignID | Links to `contacts`. |
| `status` | Enum | `active`, `archived`, `awaiting_approval`. |
| `current_mode` | Enum | Overrides contact-level engagement mode. |
| `last_message_at`| Timestamp | For session timeout logic. |

### ✉️ `messages`
Audit log of all incoming and outgoing text.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `conversation_id`| ForeignID | Links to `conversations`. |
| `sender_type` | Enum | `contact`, `agent`, `admin`. |
| `body` | Text | The message content. |
| `is_approved` | Boolean | True if sent (or Auto-Pilot). |
| `metadata` | JSON | Stores raw WAHA payloads and other metadata. |
| `remote_id` | String | The WhatsApp message ID (from WAHA). |
| `sent_at` | Timestamp | Physical time of message transmission. |

### 📎 `message_attachments`
File storage metadata for messages.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `message_id` | ForeignID | Links to `messages`. |
| `file_name` | String | Original filename. |
| `file_size` | Integer | Size in bytes. |
| `mime_type` | String | File MIME type. |
| `file_path` | String | Storage path/URL. |
| `uploaded_at` | Timestamp | Time of upload. |

### 😀 `message_reactions`
Emoji reactions on messages.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `message_id` | ForeignID | Links to `messages`. |
| `user_id` | ForeignID | Links to `users` who reacted. |
| `reaction` | String | Emoji character (e.g., 👍, ❤️). |
| `created_at` | Timestamp | Time of reaction. |

### 👁️ `read_receipts`
Message read tracking.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `message_id` | ForeignID | Links to `messages`. |
| `user_id` | ForeignID | Links to `users` who read. |
| `read_at` | Timestamp | Time of reading. |

### 📝 `approval_requests`
Gatekeeper approval queue.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `conversation_id` | ForeignID | Links to `conversations`. |
| `proposed_response` | Text | AI-generated response awaiting approval. |
| `status` | Enum | `pending`, `approved`, `rejected`. |
| `created_at` | Timestamp | Time of creation. |
| `updated_at` | Timestamp | Last update time. |

### ⏰ `scheduled_messages`
Future message queue.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `conversation_id` | ForeignID | Links to `conversations`. |
| `user_id` | ForeignID | Links to `users` who scheduled. |
| `body` | Text | Message content to send. |
| `scheduled_at` | Timestamp | When to send the message. |
| `status` | Enum | `pending`, `sent`, `failed`. |
| `sent_at` | Timestamp | Actual send time (null if pending). |

### 💾 `cache`
Laravel cache driver table.
| Field | Type | Description |
| :--- | :--- | :--- |
| `key` | String (PK) | Unique cache key. |
| `value` | MediumText | Serialized cached value. |
| `expiration` | Integer | Unix timestamp of expiration. |

### 👷 `jobs`
Laravel/Horizon queue table.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `queue` | String | Queue name. |
| `payload` | LongText | Serialized job payload. |
| `attempts` | TinyInt | Number of attempts made. |
| `reserved_at` | Integer | Unix timestamp when reserved. |
| `available_at` | Integer | Unix timestamp when available. |
| `created_at` | Integer | Unix timestamp of creation. |

### 🚫 `failed_jobs`
Failed Laravel/Horizon queue jobs.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `uuid` | String | Unique identifier for the job. |
| `connection` | Text | Connection name. |
| `queue` | Text | Queue name. |
| `payload` | LongText | Serialized job payload. |
| `exception` | LongText | Exception message and trace. |
| `failed_at` | Timestamp | Time of failure. |

### 💡 `copilot_suggestions`
AI copilot suggestion storage.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `conversation_id` | ForeignID | Links to `conversations`. |
| `suggestions` | JSON | Array of suggested responses. |
| `analysis` | Text | AI analysis of the conversation. |
| `created_at` | Timestamp | Time of creation. |

## 3. AI & Automation Tables

### 🤖 `agent_tasks`
Tracks complex background reasoning tasks.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `title` | String | User-friendly task name. |
| `description` | Text | Detailed task requirements. |
| `status` | Enum | `pending`, `processing`, `completed`, `failed`. |
| `execution_logs` | JSON | Step-by-step reasoning trace. |
| `completed_at` | Timestamp | Time the mission was finished. |

### 🔑 `gemini_api_keys`
Managed pool of Gemini API keys for high-availability rotation.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `slot` | Integer | Key slot index (1-10). |
| `api_key` | String | The actual API key (encrypted). |
| `status` | Enum | `active`, `expired`, `cooldown`. |
| `total_tokens` | BigInt | Aggregate token usage for this key. |
| `expired_at` | Timestamp | When the key hit a quota/expiry limit. |

### 🧠 `memory_embeddings_sync`
Mapping between MySQL records and Pinecone Vectors.
| Field | Type | Description |
| :--- | :--- | :--- |
| `id` | BigInt (PK) | Unique identifier. |
| `entity_type` | String | `contact`, `rule`, `conversation_summary`. |
| `entity_id` | BigInt | ID of the linked MySQL record. |
| `pinecone_vector_id`| String (Index) | The ID in the Pinecone index. |
| `raw_content` | Text | The text that was embedded. |
| `metadata` | JSON | Additional metadata for the embedding. |
| `created_at` | Timestamp | Time of creation. |

## 4. Entity Relationship Diagram (ERD)
- **Contact** hasMany **Conversations**
- **Conversation** hasMany **Messages**
- **Conversation** hasMany **ApprovalRequests** (Gatekeeper)
- **Conversation** hasMany **CopilotSuggestions** (Copilot)
- **Contact** hasMany **MemoryEmbeddingsSync**
- **Message** hasMany **MessageAttachments**
- **Message** hasMany **MessageReactions**
- **Message** hasMany **ReadReceipts**
