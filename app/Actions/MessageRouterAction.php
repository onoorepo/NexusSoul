<?php

namespace App\Actions;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ApprovalRequest;
use App\Models\CopilotSuggestion;
use App\Services\WhatsAppService;
use App\Ai\Agents\NexusAgent;
use App\Events\MessageReceived;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class MessageRouterAction
{
    public function __construct(
        protected WhatsAppService $whatsAppService,
        protected NexusAgent $agent
    ) {}

    /**
     * Estimate confidence score from AI response result (0-100)
     */
    protected function estimateConfidence(array $result): int
    {
        if (isset($result['confidence'])) {
            return (int) $result['confidence'];
        }

        if (isset($result['finish_reason'])) {
            $reason = $result['finish_reason'];
            if ($reason === 'STOP') return 95;
            if ($reason === 'MAX_TOKENS') return 70;
            if ($reason === 'SAFETY') return 50;
        }

        return 90;
    }

    /**
     * Entry point for processing incoming WhatsApp Webhooks
     */
    public function handle(array $webhookData, bool $isSync = false)
    {
        $event = $webhookData['event'] ?? '';

        if ($event !== 'message') {
            return;
        }

        $payload = $webhookData['payload'] ?? [];

        // WAHA sends newer accounts with @lid (device ID) in the 'from' field.
        // We look in: 1. sender, 2. author, 3. _data.id.remote, 4. from
        $rawFrom = $payload['sender'] ?? $payload['author'] ?? ($payload['_data']['id']['remote'] ?? $payload['from'] ?? '');

        if (str_contains($rawFrom, '@lid')) {
            $rawFrom = $payload['_data']['author'] ?? $payload['_data']['id']['user'] ?? $rawFrom;
            if (is_numeric($rawFrom) && !str_contains($rawFrom, '@')) {
                 $rawFrom .= '@lid';
            }
        }

        $from = $rawFrom;
        $isFromMe = ($payload['fromMe'] ?? false) === true;
        $from = $isFromMe ? ($payload['to'] ?? $rawFrom) : $rawFrom;
        $remoteId = $payload['id'] ?? null;
        if ($remoteId && Message::where('remote_id', $remoteId)->exists()) {
            Log::info("NexusSoul: Message {$remoteId} already exists, skipping.");
            return;
        }

        // Extract body or caption for media
        $text = $payload['body'] ?? $payload['caption'] ?? '';
        $type = $payload['type'] ?? 'chat';

        if (empty($text) && $type !== 'chat') {
            $text = "[" . strtoupper($type) . "]";
        }

        if (empty($from)) {
            Log::warning('NexusSoul: Could not extract phone from payload');
            return;
        }

        $contact = Contact::firstOrCreate(
            ['phone_number' => $from],
            ['name' => $from, 'engagement_mode' => 'manual']
        );

        $conversation = Conversation::firstOrCreate(
            ['contact_id' => $contact->id],
            ['status' => 'active', 'current_mode' => $contact->engagement_mode, 'last_message_at' => now()]
        );

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => $isFromMe ? 'admin' : 'contact',
            'body' => $text,
            'remote_id' => $remoteId,
            'metadata' => $payload,
            'sent_at' => isset($payload['timestamp']) ? \Carbon\Carbon::createFromTimestamp($payload['timestamp']) : now()
        ]);

        // Handle Attachments if any
        if (isset($payload['mediaUrl']) || isset($payload['url'])) {
            $message->update([
                'attachment_url' => $payload['mediaUrl'] ?? $payload['url'],
                'attachment_type' => $payload['mimetype'] ?? ($payload['type'] ?? 'document'),
                'attachment_name' => $payload['filename'] ?? 'attachment'
            ]);
        }

        $conversation->update(['last_message_at' => now()]);

        // Broadcast via Echo channel for real-time cross-tab sync
        broadcast(new MessageReceived($conversation->id));

        // Play notification sound for incoming (non-self) messages when enabled
        if (!$isFromMe && !$isSync) {
            Cache::put('nexus_notification_sound_' . $conversation->id, true, 5);
        }

        if ($isFromMe || $isSync) return;

        $mode = $conversation->current_mode ?? $contact->engagement_mode;

        match ($mode) {
            'auto'       => $this->handleAutoPilot($conversation, $text),
            'copilot'    => $this->handleCopilot($conversation, $text),
            'gatekeeper' => $this->handleGatekeeper($conversation, $text),
            'manual'     => Log::info("NexusSoul: Manual mode active for {$from}."),
            default      => Log::warning("NexusSoul: Unknown mode '{$mode}'"),
        };
    }

    protected function handleAutoPilot(Conversation $conversation, string $text)
    {
        $result = $this->agent->chat($conversation, $text);
        $response = $result['text'];
        $reasoning = $result['reasoning'] ?? null;

        // Check for AI errors - don't send to WhatsApp, only log
        if (str_starts_with($response, 'AI Error:') || str_contains($response, 'high demand') || str_contains($response, 'try again')) {
            Log::warning("NexusSoul: AI Error for {$conversation->contact->phone_number}: {$response}");

            // Only create a local message for monitoring, don't send to WhatsApp
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => 'agent',
                'body' => '[AI_ERROR] ' . $response,
                'reasoning' => $reasoning,
                'confidence_score' => 0,
                'is_approved' => false,
                'is_error' => true,
                'sent_at' => now()
            ]);

            broadcast(new MessageReceived($conversation->id));
            return;
        }

        // Deduplication guard: prevent duplicate agent responses
        $exists = Message::where('conversation_id', $conversation->id)
            ->where('sender_type', 'agent')
            ->where('body', $response)
            ->where('created_at', '>=', now()->subSeconds(5))
            ->exists();

        if ($exists) {
            return; // Skip duplicate
        }

        // Use dynamic confidence score from AI response, fallback to estimate if not available
        $confidence = isset($result['confidence']) ? (int) $result['confidence'] : $this->estimateConfidence($result);

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'agent',
            'body' => $response,
            'reasoning' => $reasoning,
            'confidence_score' => $confidence,
            'sent_at' => now()
        ]);

        // Strip internal annotations before sending to contact (Bug #4 fix)
        $cleanBody = preg_replace('/\[INTERNAL:.*?\]/', '', $response);
        $cleanBody = preg_replace('/Note:.*?(?=\n|$)/', '', $cleanBody);

        \App\Jobs\SendWhatsAppMessage::dispatch($conversation->contact->phone_number, $cleanBody, 'text', null, null, $msg->id);
        broadcast(new MessageReceived($conversation->id));
    }

    protected function handleCopilot(Conversation $conversation, string $text)
    {
        $copilotPrompt = "Analyze this message: '{$text}'. Provide analysis and 3 suggestions in JSON format.";
        $result = $this->agent->chat($conversation, $copilotPrompt);

        // Check for AI errors - don't send to WhatsApp, only log
        $response = $result['text'];
        if (str_starts_with($response, 'AI Error:') || str_contains($response, 'high demand') || str_contains($response, 'try again')) {
            Log::warning("NexusSoul: AI Error in Copilot for {$conversation->contact->phone_number}: {$response}");

            // Only create a local message for monitoring, don't send to WhatsApp
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => 'agent',
                'body' => '[AI_ERROR] ' . $response,
                'reasoning' => $result['reasoning'] ?? null,
                'confidence_score' => 0,
                'is_approved' => false,
                'is_error' => true,
                'sent_at' => now()
            ]);

            broadcast(new MessageReceived($conversation->id));
            return;
        }

        // Deduplication guard: prevent duplicate agent responses
        $exists = Message::where('conversation_id', $conversation->id)
            ->where('sender_type', 'agent')
            ->where('body', $response)
            ->where('created_at', '>=', now()->subSeconds(5))
            ->exists();

        if ($exists) {
            return; // Skip duplicate
        }

        $data = json_decode($response, true);

        CopilotSuggestion::create([
            'conversation_id' => $conversation->id,
            'suggestions' => $data['suggestions'] ?? ['Hello...', 'Wait...', 'Check...'],
            'analysis' => $data['analysis'] ?? 'Analyzed.'
        ]);

        // Reasoning for copilot is the analysis itself + steps
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'agent',
            'body' => '[COPILOT_ANALYSIS] ' . ($data['analysis'] ?? ''),
            'reasoning' => $result['reasoning'],
            'confidence_score' => $this->estimateConfidence($result),
            'is_approved' => false,
            'sent_at' => now()
        ]);

        $adminPhone = \Illuminate\Support\Facades\Cache::get('settings.admin_phone', '01552341338');
        // Strip internal annotations before sending to admin
        $cleanSuggestion = preg_replace('/\[INTERNAL:.*?\]/', '', ($data['suggestions'][0] ?? ''));
        $cleanSuggestion = preg_replace('/Note:.*?(?=\n|$)/', '', $cleanSuggestion);
        $this->whatsAppService->sendMessage($adminPhone, "🤖 *Copilot Suggestion*\n{$text}\n\n-> " . $cleanSuggestion);

        broadcast(new MessageReceived($conversation->id));
    }

    protected function handleGatekeeper(Conversation $conversation, string $text)
    {
        $result = $this->agent->chat($conversation, $text);

        // Check for AI errors - don't send to WhatsApp, only log
        $response = $result['text'];
        if (str_starts_with($response, 'AI Error:') || str_contains($response, 'high demand') || str_contains($response, 'try again')) {
            Log::warning("NexusSoul: AI Error in Gatekeeper for {$conversation->contact->phone_number}: {$response}");

            // Only create a local message for monitoring, don't send to WhatsApp or create approval request
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => 'agent',
                'body' => '[AI_ERROR] ' . $response,
                'reasoning' => $result['reasoning'] ?? null,
                'confidence_score' => 0,
                'is_approved' => false,
                'is_error' => true,
                'sent_at' => now()
            ]);

            broadcast(new MessageReceived($conversation->id));
            return;
        }

        // Strip internal annotations before sending to admin (Bug #4 fix)
        $cleanBody = preg_replace('/\[INTERNAL:.*?\]/', '', $response);
        $cleanBody = preg_replace('/Note:.*?(?=\n|$)/', '', $cleanBody);

        // Deduplication guard: prevent duplicate agent responses
        $exists = Message::where('conversation_id', $conversation->id)
            ->where('sender_type', 'agent')
            ->where('body', '[DRAFT] ' . $cleanBody)
            ->where('created_at', '>=', now()->subSeconds(5))
            ->exists();

        if ($exists) {
            return; // Skip duplicate
        }

        // Use dynamic confidence score from AI response, fallback to estimate if not available
        $confidence = isset($result['confidence']) ? (int) $result['confidence'] : $this->estimateConfidence($result);

        ApprovalRequest::create([
            'conversation_id' => $conversation->id,
            'proposed_response' => $cleanBody,
            'status' => 'pending'
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'agent',
            'body' => '[DRAFT] ' . $cleanBody,
            'reasoning' => $result['reasoning'],
            'confidence_score' => $confidence,
            'is_approved' => false,
            'sent_at' => now()
        ]);

        $adminPhone = \Illuminate\Support\Facades\Cache::get('settings.admin_phone', '01552341338');
        $this->whatsAppService->sendMessage($adminPhone, "🤖 *Gatekeeper Draft*\n{$text}\n\n-> " . $cleanBody);

        broadcast(new MessageReceived($conversation->id));
    }
}