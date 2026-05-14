# 🛡️ Security Protocol: Protection & Privacy

## 1. API Key Management
NexusSoul handles highly sensitive keys (WhatsApp, Gemini, Pinecone).

- **At Rest:** All third-party API keys should be stored in the `.env` file, which is excluded from version control (`.gitignore`).
- **Encrypted Storage (Planned):** For multi-tenant setups, keys stored in the database are encrypted using Laravel's `Crypt` facade (AES-256-CBC).

## 2. Webhook Security
Incoming requests from WAHA are validated to ensure they originate from the trusted instance.

- **IP Whitelisting:** Only allow POST requests from the WAHA server's static IP.
- **HMAC Validation:** Use a shared secret in the request headers to verify payload integrity.

## 3. Data Privacy & GDPR
NexusSoul processes personal data (phone numbers, message history).

- **Data Minimization:** Only store message history necessary for AI context (e.g., last 30 days).
- **Anonymization:** When syncing to Pinecone for "Global Knowledge," personally identifiable information (PII) is stripped out via AI scrubbing.
- **Right to Erasure:** A dedicated command `php artisan nexus:clear-contact {phone}` removes all traces of a user from MySQL and Pinecone.

## 4. LLM Safety Filters
Google Gemini's built-in safety settings are configured to `BLOCK_MEDIUM_AND_ABOVE` for:
- Harassment
- Hate Speech
- Sexually Explicit Content
- Dangerous Content

If a message is blocked, the system logs the incident and automatically switches the conversation to `Manual` mode.

## 5. System Hardening
- **Sanitization:** All incoming message bodies are sanitized before being displayed in the dashboard or processed by the LLM.
- **Rate Limiting:** Webhook routes are protected by Laravel's rate limiter (e.g., 60 requests per minute per IP).
- **Audit Trails:** Every AI response and admin mode-change is logged with a timestamp and responsible entity ID.
