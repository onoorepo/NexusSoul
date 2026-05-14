# 🔌 WAHA Integration: WhatsApp HTTP API Configuration

## 1. Overview
**WAHA (WhatsApp HTTP API)** is the bridge between NexusSoul and WhatsApp. It handles message reception, sending, media transfers, and device management.

---

## 2. WAHA Architecture

### 2.1 Deployment
```
┌─────────────────────────┐
│  WhatsApp Servers       │
└────────────┬────────────┘
             │
             ▼
    ┌────────────────┐
    │  WAHA Instance │  (Docker Container)
    │  - Listener    │
    │  - Sender      │
    │  - Media Mgmt  │
    └────────┬───────┘
             │
             ▼
    ┌─────────────────────┐
    │  NexusSoul (Laravel)│
    │  POST /webhook/     │
    │  whatsapp           │
    └─────────────────────┘
```

### 2.2 WAHA Configuration
```yaml
# docker-compose.yml
version: '3'
services:
  waha:
    image: devlikeapro/waha:latest
    container_name: waha
    environment:
      - WHATSAPP_API_PORT=3000
      - WEBHOOK_URL=https://nexussoul.local/api/webhook/whatsapp
      - WEBHOOK_API_KEY=${WAHA_API_KEY}
      - LOG_LEVEL=info
      - SESSIONS_STORAGE=/app/sessions
    ports:
      - "3000:3000"
    volumes:
      - ./waha-sessions:/app/sessions
    restart: unless-stopped
```

---

## 3. Webhook Payload Structure

### 3.1 Incoming Message Payload
```json
{
  "event": "message",
  "data": {
    "id": "true_20123456789@c.us_3EB0CDDC3EC70E4B5F18C05A62FFFFFF",
    "timestamp": 1715500200,
    "from": "20123456789",
    "fromName": "Ahmed Saad",
    "body": "Hello, I have a question",
    "type": "text",
    "media": null,
    "hasMedia": false,
    "ack": null,
    "vcard": null,
    "location": null,
    "buttons": null,
    "quotedMsg": null,
    "mentions": [],
    "reactions": {}
  }
}
```

### 3.2 Media Message Payload
```json
{
  "event": "message",
  "data": {
    "id": "true_20123456789@c.us_3EB0CDDC3EC70E4B5F18C05A62FFFFFF",
    "timestamp": 1715500200,
    "from": "20123456789",
    "fromName": "Ahmed Saad",
    "body": null,
    "type": "image",
    "media": {
      "url": "https://waha.local/media/12345",
      "mediaKey": "...",
      "mimetype": "image/jpeg",
      "filesize": 102400
    },
    "hasMedia": true
  }
}
```

### 3.3 Status Update Payload
```json
{
  "event": "ack",
  "data": {
    "id": "true_20123456789@c.us_3EB0CDDC3EC70E4B5F18C05A62FFFFFF",
    "timestamp": 1715500201,
    "from": "20123456789",
    "to": "20987654321",
    "ack": 3,
    "body": null
  }
}
```

---

## 4. Webhook Handling in Laravel

### 4.1 Webhook Route & Validation
```php
// routes/api.php
Route::post('/webhook/whatsapp', [WebhookController::class, 'whatsapp'])
    ->middleware(['api.key:waha']);  // Validate WAHA API key

// app/Http/Middleware/ValidateWahaApiKey.php
class ValidateWahaApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('X-Api-Key');

        if ($apiKey !== config('services.waha.api_key')) {
            return response()->json(['error' => 'Invalid API key'], 401);
        }

        return $next($request);
    }
}
```

### 4.2 Webhook Controller
```php
class WebhookController extends Controller
{
    public function whatsapp(Request $request)
    {
        $payload = $request->json()->all();
        $event = $payload['event'];

        try {
            match ($event) {
                'message' => $this->handleMessage($payload['data']),
                'ack' => $this->handleAck($payload['data']),
                'status' => $this->handleStatus($payload['data']),
                'media' => $this->handleMedia($payload['data']),
                default => Log::warning("Unknown webhook event: {$event}"),
            };

            return response()->json(['success' => true], 200);

        } catch (Exception $e) {
            Log::error('Webhook processing failed', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function handleMessage(array $data): void
    {
        $message = Message::create([
            'remote_id' => $data['id'],
            'from' => $this->normalizePhoneNumber($data['from']),
            'body' => $data['body'] ?? '',
            'type' => $data['type'],
            'timestamp' => $data['timestamp'],
        ]);

        // Route to appropriate handler
        MessageRouterAction::dispatch($message);
    }

    private function normalizePhoneNumber(string $phone): string
    {
        // Remove @c.us suffix if present
        return str_replace('@c.us', '', $phone);
    }
}
```

---

## 5. Phone Normalization & Validation

### 5.1 Phone Number Processing
```php
class PhoneNormalizer
{
    public function normalize(string $phone, string $country = 'EG'): string
    {
        // Remove common separators
        $clean = preg_replace('/[\s\-\(\)]+/', '', $phone);

        // Remove @c.us (WAHA format)
        $clean = str_replace('@c.us', '', $clean);

        // Add country code if missing
        if (!str_starts_with($clean, '+')) {
            $countryCode = match ($country) {
                'EG' => '20',
                'SA' => '966',
                'AE' => '971',
                default => '20',
            };

            if (!str_starts_with($clean, $countryCode)) {
                $clean = $countryCode . $clean;
            }
        }

        return $clean;
    }

    public function validate(string $phone): bool
    {
        $normalized = $this->normalize($phone);

        // Must be 10-15 digits with country code
        return preg_match('/^\d{10,15}$/', $normalized);
    }

    public function toWahaFormat(string $phone): string
    {
        return $this->normalize($phone) . '@c.us';
    }
}

// Usage
$normalizer = app(PhoneNormalizer::class);
$wahaPhone = $normalizer->toWahaFormat('123 456 7890');  // 20123456789@c.us
```

---

## 6. Sending Messages via WAHA

### 6.1 Text Message
```php
class SendWhatsAppMessage
{
    public function handle(Contact $contact, string $body): void
    {
        $wahaClient = app(WahaService::class);

        $response = $wahaClient->sendMessage(
            phoneNumber: $contact->phone_number,
            body: $body
        );

        // Store sent message
        Message::create([
            'conversation_id' => $contact->conversations()->latest()->first()->id,
            'sender_type' => 'agent',
            'body' => $body,
            'remote_id' => $response['messageId'],
            'is_approved' => true,
            'sent_at' => now(),
        ]);
    }
}
```

### 6.2 Media Message
```php
$wahaClient->sendMedia(
    phoneNumber: $contact->phone_number,
    mediaUrl: 'https://nexussoul.local/storage/file.pdf',
    caption: 'Here is your document'
);
```

### 6.3 Interactive Message (Buttons)
```php
$wahaClient->sendInteractive(
    phoneNumber: $contact->phone_number,
    text: 'Choose an option:',
    buttons: [
        ['id' => '1', 'title' => 'Option 1'],
        ['id' => '2', 'title' => 'Option 2'],
        ['id' => '3', 'title' => 'Option 3'],
    ]
);
```

---

## 7. Media Management

### 7.1 Media Download
```php
class DownloadMediaFromWaha
{
    public function handle(Message $message): void
    {
        if (!$message->media) {
            return;
        }

        $mediaUrl = $message->media['url'];

        try {
            // Download from WAHA
            $file = Http::get($mediaUrl);

            // Store locally
            $filename = Storage::disk('local')->put(
                'media/' . $message->id . '.' . $this->getExtension($mediaUrl),
                $file->body()
            );

            // Update message
            $message->update([
                'local_media_path' => $filename,
                'media' => array_merge(
                    $message->media,
                    ['local_path' => $filename]
                ),
            ]);

        } catch (Exception $e) {
            Log::error('Media download failed', [
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function getExtension(string $url): string
    {
        return pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    }
}
```

---

## 8. LID (Device ID) Routing

### 8.1 Multi-Device Support
```php
// WAHA supports multiple WhatsApp accounts via LID

class WahaService
{
    public function sendMessage(
        string $phoneNumber,
        string $body,
        ?string $lid = null  // Specific device ID
    ): array {
        return Http::post('http://waha:3000/api/sendMessage', [
            'chatId' => "{$phoneNumber}@c.us",
            'body' => $body,
            'sessionName' => $lid ?? 'default',  // Route to specific device
        ])->json();
    }
}

// Store which device handled each contact
Contact::update([
    'preferred_waha_device' => 'device_1',  // Use this device for replies
]);
```

---

## 9. WAHA API Reference

### 9.1 Common Endpoints
```
POST   /api/sendMessage          - Send text message
POST   /api/sendMedia            - Send image/file
POST   /api/sendInteractive      - Send buttons
GET    /api/chats                - List all chats
GET    /api/contacts             - List contacts
GET    /api/sessions             - List active sessions
POST   /api/sessions/start       - Start new session
POST   /api/sessions/stop        - Stop session
GET    /api/session/qr           - Get QR code for scanning
```

### 9.2 Status Codes
| Code | Meaning | Action |
| :--- | :--- | :--- |
| 200 | Success | Message sent/received |
| 429 | Rate limit | Retry with backoff |
| 401 | Unauthorized | Check API key |
| 404 | Not found | Contact/session doesn't exist |
| 500 | Server error | Check WAHA logs |

---

## 10. Error Handling

### 10.1 Common Errors
```php
class WahaErrorHandler
{
    public function handle(Exception $e): void
    {
        match (true) {
            // Invalid phone number
            str_contains($e->getMessage(), 'invalid') =>
                throw new InvalidPhoneNumberException(),

            // Session expired
            str_contains($e->getMessage(), 'session') =>
                throw new SessionExpiredException(),

            // Rate limited
            str_contains($e->getMessage(), 'rate limit') =>
                throw new RateLimitException(),

            // Message too long
            str_contains($e->getMessage(), 'too long') =>
                throw new MessageTooLongException(),

            // Network error
            $e instanceof ConnectionException =>
                throw new WahaUnavailableException(),

            default =>
                throw new WahaException($e->getMessage()),
        };
    }
}
```

---

## 11. Configuration (.env)

```env
# WAHA Configuration
WAHA_API_URL=http://waha:3000
WAHA_API_KEY=your-secret-api-key
WAHA_WEBHOOK_TIMEOUT=30

# Phone Normalization
PHONE_DEFAULT_COUNTRY=EG
PHONE_VALIDATION_STRICT=true

# Media
WAHA_MEDIA_MAX_SIZE_MB=100
WAHA_MEDIA_STORAGE_PATH=/storage/media
```

---

## 12. Monitoring WAHA Health

```bash
# Check WAHA status
curl http://waha:3000/api/health

# List active sessions
curl http://waha:3000/api/sessions

# Check recent webhooks
php artisan webhook:status
```

---

## 13. Best Practices

1. **Phone Normalization**: Always normalize before lookups
2. **Message Retry**: Implement exponential backoff for failures
3. **Media Limits**: Respect file size and type limits
4. **Rate Limiting**: Spread messages to avoid throttling
5. **Error Handling**: Gracefully handle network failures
6. **Logging**: Log all webhook events for audit trail
7. **Validation**: Validate all incoming webhooks
8. **Security**: Secure API key and webhook validation

---

## 14. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| Webhook not received | WAHA misconfigured | Check webhook URL and API key |
| Messages not sending | Session inactive | Re-scan QR code to activate |
| Phone number invalid | Format issues | Use PhoneNormalizer class |
| Media download fails | Network error | Retry with exponential backoff |
