<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\WhatsAppService;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use Carbon\Carbon;

class WhatsAppSyncCommand extends Command
{
    protected $signature = 'whatsapp:sync {--messages : Also sync recent messages for each chat}';
    protected $description = 'Sync WhatsApp chats and contacts from WAHA to local database';

    public function handle(WhatsAppService $service)
    {
        $this->info('Starting WhatsApp sync...');

        $chats = $service->getChats();
        
        if (empty($chats)) {
            $this->error('No chats found or failed to connect to WAHA.');
            return;
        }

        $this->info('Found ' . count($chats) . ' chats. Processing...');

        foreach ($chats as $chat) {
            $chatId = $chat['id'];
            $name = $chat['name'] ?? $chatId;
            $phoneNumber = explode('@', $chatId)[0];

            // 1. Sync Contact
            $contact = Contact::updateOrCreate(
                ['phone_number' => $phoneNumber],
                ['name' => $name]
            );

            // 2. Sync Conversation
            $conversation = Conversation::updateOrCreate(
                ['contact_id' => $contact->id],
                [
                    'status' => 'active',
                    'last_message_at' => isset($chat['timestamp']) ? Carbon::createFromTimestamp($chat['timestamp']) : now()
                ]
            );

            $this->info("Synced chat: {$name} ({$chatId})");

            // 3. Optional: Sync Messages
            if ($this->option('messages')) {
                $this->syncMessages($service, $conversation, $chatId);
            }
        }

        $this->info('Sync completed successfully!');
    }

    protected function syncMessages($service, $conversation, $chatId)
    {
        $this->info("Fetching messages for {$chatId}...");
        $messages = $service->getMessages($chatId);

        if (empty($messages)) return;

        foreach ($messages as $msg) {
            // WAHA message format: { id, body, fromMe, timestamp, type, ... }
            Message::updateOrCreate(
                ['remote_id' => $msg['id']], 
                [
                    'conversation_id' => $conversation->id,
                    'sender_type' => ($msg['fromMe'] ?? false) ? 'admin' : 'contact',
                    'body' => $msg['body'] ?? ($msg['type'] ?? 'media'),
                    'is_approved' => true,
                    'sent_at' => Carbon::createFromTimestamp($msg['timestamp']),
                    'metadata' => $msg
                ]
            );
        }
    }
}
