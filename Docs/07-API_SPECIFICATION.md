# 🔌 API Specification: Internal & External

## 1. Inbound Webhook (WAHA to NexusSoul)
NexusSoul listens for incoming WhatsApp events via the `WhatsAppWebhookController`.

### **Endpoint:** `POST /api/webhook/whatsapp`
**Authorization:** Optional (Secured via IP Whitelist or Shared Secret in Headers).

**Payload Structure (WAHA standard):**
```json
{
  "id": "true_123456789@c.us_ABCDE",
  "timestamp": 1625068800,
  "from": "20123456789@c.us",
  "to": "20198765432@c.us",
  "body": "Hello, I need help with my account.",
  "type": "chat",
  "fromMe": false,
  "isGroup": false,
  "session": "default"
}
```

## 2. Outbound Messaging (NexusSoul to WAHA)
Messages are sent via the `WhatsAppService` using Guzzle/Http client.

### **Endpoint:** `POST {WHATSAPP_API_URL}/api/sendText`
**Headers:**
- `X-Api-Key`: `{WHATSAPP_API_KEY}`
- `Content-Type`: `application/json`

**Request Body:**
```json
{
  "chatId": "20123456789@c.us",
  "text": "Hello! I am NexusSoul, your AI assistant. How can I help you today?",
  "session": "default"
}
```

## 3. Internal AI API (NexusAgent)
Interaction with Google Gemini is handled via the `generativelanguage` API.

### **Embedding Generation**
**Endpoint:** `POST https://generativelanguage.googleapis.com/v1/models/text-embedding-004:embedContent?key={GEMINI_API_KEY}`
**Payload:**
```json
{
  "model": "models/text-embedding-004",
  "content": {
    "parts": [{"text": "Sample text for embedding"}]
  }
}
```

## 4. Vector DB API (Pinecone)
Interaction with Pinecone via the `probots-io/pinecone-php` SDK.

### **Search Query**
**Endpoint:** `POST https://{INDEX_HOST}/query`
**Payload:**
```json
{
  "vector": [0.1, 0.2, ...],
  "topK": 5,
  "includeMetadata": true,
  "filter": {
    "contact_id": {"$eq": 123}
  }
}
```

## 5. Hub Contact API
Internal API for contact management and intelligence operations.

### **Get Contact Profile**
**Endpoint:** `GET /api/hub/contacts/{id}/profile`
**Authorization:** `auth:sanctum`
**Response:**
```json
{
  "identity": {
    "id": 123,
    "name": "John Doe",
    "phone_number": "20123456789",
    "whatsapp_id": "20123456789@c.us"
  },
  "active_rules": [
    {"id": 1, "description": "Always greet warmly", "priority": 10},
    {"id": 2, "description": "Never discuss politics", "priority": 8}
  ],
  "relevant_memories": [
    {
      "id": 456,
      "content": "Customer prefers email over phone calls",
      "metadata": {"source": "call_log", "confidence": 0.9}
    }
  ],
  "last_notes": [
    {"id": 789, "content": "Called back on 2024-01-15, left voicemail", "created_at": "2024-01-15T10:30:00Z"}
  ]
}
```

### **Get Agent Context**
**Endpoint:** `GET /api/hub/contacts/{id}/agent-context`
**Authorization:** `auth:sanctum`
**Response:** Same structure as profile but optimized for AI consumption.

### **Get Contact Info**
**Endpoint:** `GET /api/hub/contacts/{id}/info`
**Authorization:** `auth:sanctum`
**Response:**
```json
{
  "id": 123,
  "phone_number": "20123456789",
  "name": "John Doe",
  "email": "john@example.com",
  "sensitivity_level": "medium",
  "engagement_mode": "auto",
  "metadata": {"tags": ["vip", "enterprise"]},
  "social_handles": {"twitter": "@johndoe"},
  "preferences": {"contact_time": "business_hours"},
  "character_traits": {"communication_style": "formal"},
  "events": [{"type": "birthday", "date": "1990-05-15"}],
  "is_blocked": false,
  "notifications_muted": false
}
```

### **Get Memories**
**Endpoint:** `GET /api/hub/contacts/{id}/memories`
**Authorization:** `auth:sanctum`
**Response:**
```json
[
  {
    "id": 456,
    "content": "Customer prefers email over phone calls",
    "metadata": {"source": "call_log", "confidence": 0.9},
    "created_at": "2024-01-10T14:22:00Z"
  },
  {
    "id": 457,
    "content": "Always mentions budget constraints in Q4",
    "metadata": {"source": "meeting_notes", "confidence": 0.8},
    "created_at": "2023-10-05T09:15:00Z"
  }
]
```

### **Get Rules**
**Endpoint:** `GET /api/hub/contacts/{id}/rules`
**Authorization:** `auth:sanctum`
**Response:**
```json
[
  {
    "id": 1,
    "description": "Always greet warmly",
    "priority": 10,
    "is_active": true
  },
  {
    "id": 2,
    "description": "Never discuss politics",
    "priority": 8,
    "is_active": true
  }
]
```

### **Get Notes**
**Endpoint:** `GET /api/hub/contacts/{id}/notes`
**Authorization:** `auth:sanctum`
**Response:**
```json
[
  {
    "id": 789,
    "content": "Called back on 2024-01-15, left voicemail",
    "created_at": "2024-01-15T10:30:00Z"
  },
  {
    "id": 790,
    "content": "Followed up via email on 2024-01-16",
    "created_at": "2024-01-16T15:45:00Z"
  }
]
```

### **Update Contact Attribute**
**Endpoint:** `POST /api/hub/contacts/{id}/attribute`
**Authorization:** `auth:sanctum`
**Request Body:**
```json
{
  "key": "email",
  "value": "john.new@example.com"
}
```
**Response:**
```json
{
  "success": true,
  "message": "Attribute updated successfully"
}
```

### **Memorize Fact**
**Endpoint:** `POST /api/hub/contacts/{id}/memorize`
**Authorization:** `auth:sanctum`
**Request Body:**
```json
{
  "content": "Customer mentioned they're planning a vacation to Japan next month",
  "metadata": {
    "source": "conversation",
    "confidence": 0.95,
    "tags": ["travel", "japan", "vacation"]
  }
}
```
**Response:**
```json
{
  "success": true,
  "memory_id": 458,
  "message": "Fact memorized successfully"
}
```

### **Append Rule**
**Endpoint:** `POST /api/hub/contacts/{id}/append`
**Authorization:** `auth:sanctum`
**Request Body:**
```json
{
  "description": "Always ask about family before business",
  "priority": 5
}
```
**Response:**
```json
{
  "success": true,
  "rule_id": 3,
  "message": "Rule added successfully"
}
```

## 6. Task Control API
Endpoints for managing autonomous agent tasks.

### **Control Task**
**Endpoint:** `POST /api/tasks/{id}/control`
**Authorization:** `auth:sanctum`
**Request Body:**
```json
{
  "action": "pause"  // or: resume, cancel, restart
}
```
**Response:**
```json
{
  "success": true,
  "message": "Task paused successfully",
  "task": {
    "id": 123,
    "status": "paused",
    "current_step": 5
  }
}
```

### **Get Task Registry**
**Endpoint:** `GET /api/tasks/{id}/registry`
**Authorization:** `auth:sanctum`
**Response:**
```json
[
  {
    "id": 1,
    "task_id": 123,
    "type": "SYSTEM",
    "content": "PRE-FLIGHT: Aggregating intelligence from Hub for contact [John Doe].",
    "created_at": "2024-01-17T09:15:22Z"
  },
  {
    "id": 2,
    "task_id": 123,
    "type": "THINKING",
    "content": "Analyzing customer's vacation plans to Japan",
    "created_at": "2024-01-17T09:15:25Z"
  }
]
```

### **Get Task Details**
**Endpoint:** `GET /api/tasks/{id}`
**Authorization:** `auth:sanctum`
**Response:**
```json
{
  "id": 123,
  "title": "Research visa requirements for Japan",
  "description": "Find current visa requirements for Japanese tourists including processing times and required documents",
  "status": "processing",
  "execution_logs": ["Step 1: Searching for official sources...", "Step 2: Cross-referencing multiple government sites..."],
  "created_at": "2024-01-17T09:14:00Z",
  "updated_at": "2024-01-17T09:16:30Z"
}
```

## 7. WebSocket Events
Real-time events broadcast via Pusher/Echo for Livewire component updates.

### **Message Received**
**Channel:** `chats`
**Event:** `MessageReceived`
**Payload:**
```json
{
  "conversation_id": 123
}
```

### **User Typing**
**Channel:** `chats`
**Event:** `UserTyping`
**Payload:**
```json
{
  "conversation_id": 123,
  "user_id": 456
}
```

### **User Stopped Typing**
**Channel:** `chats`
**Event:** `UserStoppedTyping`
**Payload:**
```json
{
  "conversation_id": 123,
  "user_id": 456
}
```

### **AI Retry Event**
**Channel:** `nexus-retry`
**Event:** `AiRetryEvent`
**Payload:**
```json
{
  "conversation_id": "123",
  "from_model": "gemini-2.5-flash",
  "to_model": "gemini-2.5-pro",
  "attempt": 2
}
```

### **System Log Event**
**Channel:** `system`
**Event:** `SystemLogEvent`
**Payload:**
```json
{
  "task_id": 123,
  "type": "SYSTEM",
  "content": "PRE-FLIGHT: Aggregating intelligence from Hub for contact [John Doe].",
  "metadata": {"error": null}
}
```

### **Gemini Key Rotated**
**Channel:** `system`
**Event:** `GeminiKeyRotated`
**Payload:**
```json
{
  "slot": 3,
  "error": "QUOTA_EXCEEDED",
  "source": "nexus_chat",
  "taskId": 123
}
```

### **Contact Profile Updated**
**Channel:** (Not broadcast - listener only)
**Event:** `ContactProfileUpdated`
**Payload:**
```json
{
  "id": 123
}
```
