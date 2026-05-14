# 🧪 Testing & Debugging Guide

## 1. Manual Testing via Artisan Tinker
Tinker is the fastest way to simulate interactions without sending actual WhatsApp messages.

```bash
php artisan tinker

# Simulate a message arrival
$router = app(App\Actions\MessageRouterAction::class);
$payload = [
    'from' => '20123456789@c.us',
    'body' => 'Test message for AI'
];
$router->handle($payload);

# Check AI response logs
App\Models\Message::latest()->first()->body;
```

## 2. API / Webhook Mocking (CURL)
Use CURL to verify the webhook controller is correctly receiving and processing payloads.

```bash
curl -X POST http://localhost/api/webhook/whatsapp \
     -H "Content-Type: application/json" \
     -d '{
           "from": "20123456789@c.us",
           "body": "Mocked message from CURL"
         }'
```

## 3. Automated Feature Tests
Run the PHPUnit suite to ensure core services (Vector, WhatsApp, Router) are functioning.

```bash
# Run all tests
php artisan test

# Run a specific test class
php artisan test --filter=VectorServiceTest
```

## 4. Log Monitoring
- **Laravel Logs:** `tail -f storage/logs/laravel.log` (Check for AI/DB errors).
- **Queue/Horizon:** `php artisan horizon` (Monitor background job failures).
- **WAHA Logs:** Check your Docker logs for WhatsApp connection issues.

## 5. Common Debugging Scenarios
- **AI is not responding:** Check `GEMINI_API_KEY`. Verify the user is in `Auto-Pilot` mode in the `contacts` table.
- **Pinecone context missing:** Ensure the `VectorService` is getting a 200 response from Gemini Embeddings. Check the `memory_embeddings_sync` table.
- **WAHA 401 Unauthorized:** Ensure `WHATSAPP_API_KEY` matches the key on the WAHA server.
