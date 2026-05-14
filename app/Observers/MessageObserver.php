<?php

namespace App\Observers;

use App\Models\Message;

class MessageObserver
{
    /**
     * Handle the Message "created" event.
     */
    public function created(Message $message): void
    {
        // Automatically update the conversation's last_message_at when a new message is created
        $message->conversation()
            ->where('last_message_at', '<', $message->sent_at)
            ->update(['last_message_at' => $message->sent_at]);
    }
}