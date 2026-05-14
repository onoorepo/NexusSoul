<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\ScheduledMessage;
use App\Models\Message;
use App\Models\Conversation;
use App\Events\MessageReceived;
use Illuminate\Support\Facades\Log;

class SendScheduledMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $scheduledMessageId;
    public $timeout = 30;
    public $tries = 3;

    public function __construct(int $scheduledMessageId)
    {
        $this->scheduledMessageId = $scheduledMessageId;
    }

    public function handle()
    {
        $scheduled = ScheduledMessage::find($this->scheduledMessageId);
        if (!$scheduled) {
            Log::warning("SendScheduledMessage: Record not found ID {$this->scheduledMessageId}");
            return;
        }

        if ($scheduled->status !== 'pending') {
            Log::info("SendScheduledMessage: Already handled (status: {$scheduled->status}) ID {$this->scheduledMessageId}");
            return;
        }

        $conversation = $scheduled->conversation;
        if (!$conversation || !$conversation->contact) {
            $scheduled->update(['status' => 'failed', 'error_message' => 'Conversation or contact missing']);
            return;
        }

        try {
            // Save as Message record
            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => 'admin',
                'body' => $scheduled->body,
                'is_approved' => true,
                'sent_at' => now(),
                'metadata' => ['scheduled' => true, 'scheduled_id' => $scheduled->id]
            ]);

            // Update scheduled record
            $scheduled->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            // Dispatch to WhatsApp queue
            \App\Jobs\SendWhatsAppMessage::dispatch(
                $conversation->contact->phone_number,
                $scheduled->body,
                'text',
                null,
                null,
                $msg->id
            );

            // Broadcast
            MessageReceived::dispatch($conversation->id);

            Log::info("SendScheduledMessage: Sent ID {$this->scheduledMessageId} to {$conversation->contact->phone_number}");

        } catch (\Exception $e) {
            $scheduled->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            Log::error("SendScheduledMessage failed: " . $e->getMessage());
        }
    }
}
