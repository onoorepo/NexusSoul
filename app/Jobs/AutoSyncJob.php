<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\WhatsAppService;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Events\MessageReceived;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AutoSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 55; // seconds (leave 5 sec buffer before 60)
    public $tries = 3;

    public function handle(WhatsAppService $service)
    {
        Log::info('AutoSyncJob: Starting WhatsApp sync...');

        try {
            $chats = $service->getChats();
            
            if (empty($chats)) {
                Log::warning('AutoSyncJob: No chats found or failed to connect to WAHA.');
                $this->reschedule();
                return;
            }

            Log::info('AutoSyncJob: Found ' . count($chats) . ' chats. Processing...');

            foreach ($chats as $chat) {
                $this->processChat($service, $chat);
            }

            Log::info('AutoSyncJob: Sync completed successfully!');
        } catch (\Exception $e) {
            Log::error('AutoSyncJob Exception: ' . $e->getMessage());
        }

        // Re-schedule itself for next run in 10 seconds
        $this->reschedule();
    }

    protected function processChat(WhatsAppService $service, array $chat)
    {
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

        // 3. Sync recent messages (last 20 to avoid overload)
        $messages = $service->getMessages($chatId);
        if (!empty($messages)) {
            foreach ($messages as $msg) {
                // Dispatch individual message sync jobs
                // Set isSync = true to avoid AI responses during periodic sync
                SyncWhatsAppMessageJob::dispatch($msg, true);
            }
        }

        Log::info("AutoSyncJob: Synced chat: {$name} ({$chatId})");
    }

    protected function reschedule()
    {
        // Re-dispatch this job after 10 seconds to create a continuous loop
        self::dispatch()->delay(now()->addSeconds(10));
    }
}
