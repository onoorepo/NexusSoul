<?php

namespace App\Livewire;

use App\Livewire\Traits\TracksActionProgress;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\CopilotSuggestion;
use App\Services\WhatsAppService;
use Livewire\Component;

class ChatCockpit extends Component
{
    use TracksActionProgress;

    public $conversationId;
    public $newMessage = '';

    public function mount($id)
    {
        $this->conversationId = $id;
    }

    public function sendMessage(WhatsAppService $service)
    {
        if (empty($this->newMessage)) return;

        $actionId = $this->startAction('message_send', 'Sending message...', 5.0);

        $conversation = Conversation::find($this->conversationId);

        $service->sendMessage($conversation->contact->phone_number, $this->newMessage);

        Message::create([
            'conversation_id' => $this->conversationId,
            'sender_type' => 'admin',
            'body' => $this->newMessage
        ]);

        $this->completeAction($actionId);
        $this->newMessage = '';
    }

    public function sendSuggestion($body, WhatsAppService $service)
    {
        $actionId = $this->startAction('message_send', 'Sending suggestion...', 5.0);
        
        $conversation = Conversation::find($this->conversationId);
        $service->sendMessage($conversation->contact->phone_number, $body);

        Message::create([
            'conversation_id' => $this->conversationId,
            'sender_type' => 'admin',
            'body' => $body
        ]);
        
        $this->completeAction($actionId);
    }

    public function render()
    {
        $conversation = Conversation::with(['contact', 'messages'])->find($this->conversationId);

        $latestSuggestion = CopilotSuggestion::where('conversation_id', $this->conversationId)
            ->latest()
            ->first();

        return view('livewire.chat-cockpit', [
            'conversation' => $conversation,
            'suggestion' => $latestSuggestion
        ]);
    }
}
