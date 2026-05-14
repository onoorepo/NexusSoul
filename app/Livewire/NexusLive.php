<?php

namespace App\Livewire;

use App\Services\WhatsAppService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Cache;

class NexusLive extends Component
{
    use WithFileUploads;

    public $activeChatId = null;
    public $messageBody = '';
    public $search = '';
    public $showSidebar = true;
    public $image;
    public $file;
    public $showEmojiPicker = false;
    public $isLoaded = false;
    public $loadingLog = 'Initializing session...';
    public $selectedReasoning = null;

    // Common emojis
    public $emojis = ['😀', '😂', '😍', '👍', '🙏', '🔥', '❤️', '✅', '❌', '🚀', '⭐', '📍', '😎', '💯', '👏', '🙌', '✨', '⚡', '🎉', '💡'];

    public function mount()
    {
        // Defer loading to loadInitialData for the loader
    }

    public function loadInitialData(WhatsAppService $service)
    {
        \App\Events\SystemLogEvent::dispatch("Syncing WhatsApp session...", 20);
        $this->loadingLog = 'Syncing WAHA chats...';
        
        // Fetch to warm up cache
        Cache::remember('waha_chats', 5, function() use ($service) {
            return $service->getChats();
        });
        
        $this->isLoaded = true;
        \App\Events\SystemLogEvent::dispatch("WhatsApp session synced", 100);
    }

    public function loadChat($chatId)
    {
        $this->activeChatId = $chatId;
        $this->messageBody = '';
        $this->showSidebar = false;
        $this->showEmojiPicker = false;
        $this->dispatch('chatLoaded');
    }

    public function addEmoji($emoji)
    {
        $this->messageBody .= $emoji;
    }

    public function toggleEmojiPicker()
    {
        $this->showEmojiPicker = !$this->showEmojiPicker;
    }

    public function updatedImage()
    {
        if (!$this->activeChatId) return;

        $this->validate([
            'image' => 'image|max:10240', // 10MB
        ]);

        $path = $this->image->store('whatsapp/images', 'public');
        $url = asset('storage/' . $path);
        
        \App\Jobs\SendWhatsAppMessage::dispatch($this->activeChatId, 'Sent via NexusSoul', 'image', $url);
        
        $this->image = null;
    }

    public function updatedFile()
    {
        if (!$this->activeChatId) return;

        $this->validate([
            'file' => 'max:20480', // 20MB
        ]);

        $path = $this->file->store('whatsapp/files', 'public');
        $url = asset('storage/' . $path);
        
        \App\Jobs\SendWhatsAppMessage::dispatch($this->activeChatId, null, 'file', $url, $this->file->getClientOriginalName());
        
        $this->file = null;
    }

    public function sendMessage(\App\Services\WhatsAppService $service)
    {
        if (!$this->activeChatId || empty(trim($this->messageBody))) {
            return;
        }

        \App\Events\SystemLogEvent::dispatch("Sending message...", 50);

        // Try to save to local DB if contact exists
        $phone = str_replace(['@c.us', '@g.us', '@lid'], '', $this->activeChatId);
        $contact = \App\Models\Contact::where('phone_number', $phone)->first();
        if ($contact) {
            $conversation = \App\Models\Conversation::firstOrCreate(
                ['contact_id' => $contact->id],
                ['status' => 'active']
            );
            
            \App\Models\Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => 'admin',
                'body' => $this->messageBody,
                'is_approved' => true,
                'sent_at' => now(),
            ]);

            $conversation->update(['last_message_at' => now()]);
        }

        // Dispatch background job for WhatsApp
        \App\Jobs\SendWhatsAppMessage::dispatch($this->activeChatId, $this->messageBody);

        $this->messageBody = '';
        $this->showEmojiPicker = false;
        $this->dispatch('chatLoaded');
    }

    #[On('echo:chats,MessageReceived')]
    public function updateMessages()
    {
        // Clear caches so we fetch fresh data on render
        Cache::forget('waha_chats');
        if ($this->activeChatId) {
            Cache::forget('waha_msgs_'.$this->activeChatId);
        }
    }

    public function render(\App\Services\WhatsAppService $service)
    {
        $chats = [];
        $messages = [];
        $activeChat = null;

        if ($this->isLoaded) {
            $wahaChats = Cache::remember('waha_chats', 2, function() use ($service) {
                return $service->getChats();
            });

            $allChats = collect($wahaChats)->map(function($chat) {
                $chatId = $chat['id']['_serialized'] ?? ($chat['id'] ?? '');
                if(is_array($chatId)) $chatId = $chatId['_serialized'] ?? '';
                
                $timestamp = $chat['timestamp'] ?? time();
                if(isset($chat['lastMessage']['timestamp'])) {
                    $timestamp = $chat['lastMessage']['timestamp'];
                }

                return [
                    'id' => (string) $chatId,
                    'name' => $chat['name'] ?? explode('@', $chatId)[0],
                    'picture' => null,
                    'lastMessage' => [
                        'body' => $chat['lastMessage']['body'] ?? 'No messages',
                        'timestamp' => $timestamp,
                    ]
                ];
            })->sortByDesc('lastMessage.timestamp')->values()->toArray();

            $chats = collect($allChats)->filter(function($chat) {
                if (empty($this->search)) return true;
                $name = $chat['name'] ?? $chat['id'] ?? '';
                return str_contains(strtolower($name), strtolower($this->search));
            })->toArray();

            if ($this->activeChatId) {
                $activeChat = collect($allChats)->firstWhere('id', $this->activeChatId);
                
                if (!$activeChat) {
                    $activeChat = [
                        'id' => $this->activeChatId,
                        'name' => explode('@', $this->activeChatId)[0],
                        'picture' => null,
                    ];
                }

                $wahaMessages = Cache::remember('waha_msgs_'.$this->activeChatId, 2, function() use ($service) {
                    return $service->getMessages($this->activeChatId);
                });

                $messages = collect($wahaMessages)->map(function($msg) {
                    $remoteId = $msg['id']['_serialized'] ?? ($msg['id'] ?? null);
                    $localMsg = \App\Models\Message::where('remote_id', $remoteId)->first();
                    
                    return [
                        'id' => $remoteId,
                        'body' => $msg['body'] ?? '',
                        'timestamp' => $msg['timestamp'] ?? time(),
                        'fromMe' => $msg['fromMe'] ?? false,
                        'hasMedia' => $msg['hasMedia'] ?? false,
                        'mediaUrl' => null,
                        'reasoning' => $localMsg?->reasoning
                    ];
                })->sortBy('timestamp')->values()->toArray();
            }
        }

        return view('livewire.nexus-live', [
            'chats' => $chats,
            'messages' => $messages,
            'activeChat' => $activeChat,
        ]);
    }
}
