# 🛠️ Troubleshooting & FAQs

## 1. Common Operational Issues

### **❌ WhatsApp Messages Not Arriving**
- **Symptom:** AI generates response in logs, but WhatsApp user receives nothing.
- **Fix:** 
    1. Check if WAHA session is `CONNECTED`.
    2. Verify `WHATSAPP_API_URL` and `WHATSAPP_API_KEY` in `.env`.
    3. Check WAHA logs for `REJECTED` or `RATE_LIMIT` errors.

### **❌ AI "Hallucinating" Old Info**
- **Symptom:** AI gives outdated pricing or rules.
- **Fix:** 
    1. Check Pinecone `entity_type = global_rule`.
    2. Use the `nexus:memory-flush` command for that specific rule.
    3. Ensure `MemoryRetrieverService` is ranking the newest vectors correctly.

### **❌ Webhook Returning 500**
- **Symptom:** WAHA logs show 500 errors when sending webhooks to NexusSoul.
- **Fix:** 
    1. Check `storage/logs/laravel.log` for database connection failures.
    2. Ensure `MessageRouterAction` isn't crashing on an unhandled exception.
    3. Verify the `contacts` table allows `NULL` for names.

### **❌ 419 Page Expired / Nexus Web Buttons Not Responding**
- **Symptom:** You click "Send" or change "Mode" and nothing happens (Console shows 419).
- **Fix:** 
    1. Ensure `<meta name="csrf-token">` exists in `app.blade.php`.
    2. Refresh the page to regenerate the session token.
    3. If on a subdirectory, ensure `RewriteBase /ns/` is set in `.htaccess`.

### **❌ LID Account Identifiers (@lid)**
- **Symptom:** Messages from newer WhatsApp accounts show long numbers starting with `83...`.
- **Fix:** The system now automatically handles LIDs. If messages fail to send back, ensure the `phone_number` in the database includes the `@lid` suffix. The `normalisePhone()` utility handles this routing.

## 2. AI Specific Errors

### **⚠️ Gemini Safety Block**
- **Message:** *"I cannot assist with this request."*
- **Reason:** The user's input triggered Google's safety filters (Harassment, etc.).
- **Fix:** The system automatically notifies the admin. Review the message in the Dashboard.

### **⚠️ Pinecone Search Timeout**
- **Message:** *"Degraded mode: No memory available."*
- **Fix:** Check if the Pinecone pod is active. Verify the region environment is correct in config.

## 3. Frequently Asked Questions (FAQs)

**Q: How do I reset the AI memory for a specific person?**
A: Run `php artisan nexus:clear-memory {phone}`. This will delete all vectors associated with their `contact_id`.

**Q: Can I run NexusSoul on a shared hosting?**
A: No. It requires Redis, Horizon, and the ability to run long-running PHP processes. A VPS with at least 4GB RAM is recommended.

**Q: How do I change the AI personality?**
A: Edit the `Base System Prompt` in `app/Ai/Agents/NexusAgent.php` or `app/Services/AiPromptBuilder.php`.
