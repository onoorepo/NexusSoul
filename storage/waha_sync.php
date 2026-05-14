<?php

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\WhatsAppService;
use Illuminate\Support\Carbon;

$service = app(WhatsAppService::class);
echo "Fetching chats from WAHA...\n";
$chats = $service->getChats();

if (empty($chats)) {
    echo "No chats returned.\n";
    exit;
}

echo "Found " . count($chats) . " chats. Syncing to local DB...\n";

foreach ($chats as $chat) {
    // Only process actual contacts/groups
    $phone = $chat['id']['_serialized'] ?? '';
    if (!$phone) continue;
    
    $name = $chat['name'] ?? explode('@', $phone)[0];
    
    $contact = Contact::firstOrCreate(
        ['phone_number' => $phone],
        ['name' => $name, 'engagement_mode' => 'auto', 'sensitivity_level' => 'normal']
    );

    $lastMessageTs = $chat['timestamp'] ?? time();
    $lastMessageAt = Carbon::createFromTimestamp($lastMessageTs);

    $conversation = Conversation::updateOrCreate(
        ['contact_id' => $contact->id],
        ['status' => 'active', 'current_mode' => 'bot', 'last_message_at' => $lastMessageAt]
    );

    if (isset($chat['lastMessage']['id']['id'])) {
        $body = $chat['lastMessage']['body'] ?? '';
        $fromMe = $chat['lastMessage']['fromMe'] ?? false;
        
        Message::updateOrCreate(
            ['conversation_id' => $conversation->id, 'body' => $body, 'sent_at' => $lastMessageAt],
            ['sender_type' => $fromMe ? 'admin' : 'user', 'is_approved' => true]
        );
    }
}

echo "Sync complete!\n";
