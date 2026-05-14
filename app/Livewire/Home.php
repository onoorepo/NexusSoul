<?php

namespace App\Livewire;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\AgentTask;
use App\Models\Message;
use Livewire\Component;

class Home extends Component
{
    public function render()
    {
        return view('livewire.home', [
            'stats' => [
                'contacts' => Contact::count(),
                'active_chats' => Conversation::where('status', 'active')->count(),
                'pending_tasks' => AgentTask::where('status', 'pending')->count(),
                'total_messages' => Message::count(),
            ],
            'recent_contacts' => Contact::latest()->take(5)->get(),
        ]);
    }
}
