<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageReaction;
use App\Models\CopilotSuggestion;
use App\Models\Contact;
use App\Models\User;
use App\Events\MessageReceived;
use App\Events\SystemLogEvent;
use App\Livewire\Traits\TracksActionProgress;
use App\Services\ActionProgressService;
use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class NexusWeb extends Component
{
    use TracksActionProgress;
    public $activeConversationId;
    public $messageBody = '';
    public $engagementMode = 'manual';
    public $replyingToId = null;
    public $replyingToPreview = '';
    public $conversationsFilter = 'all';

    public $showEditModal = false;
    public $editingMessageId = null;
    public $editingMessageBody = '';
    public $showLinkPreview = false;
    public $showCodePreview = false;
    public $showTranscriptExport = false;
    public $showThemeToggle = false;
    public $showNotificationsSettings = false;
    public $showKeyboardShortcuts = false;
    public $darkMode = true;
public $notificationSoundEnabled = true;
     public $readReceiptsEnabled = true;
     public $notificationVolume = 80;
    public $filterSenderType = 'all';
    public $filterHasReactions = false;
    public $filterHasErrors = false;
    public $isTyping = false;
    public $onlineUsers = [];
    public $loadingMessages = false;

    // Loading/Progress bar
    public $showProgress = false;
    public $progressPercent = 0;
    public $progressMessage = '';

    // Log Panel
    public $showLogPanel = false;
    public $logs = [];
    public $logFilterCategory = '';
    public $logFilterType = '';
    public $logSearch = '';

    // Search / filters
    public $conversationSearch = '';
    public $messageSearch = '';

    // Date filters (used by blade)
    public $dateFrom = null;
    public $dateTo = null;



    // Contact Control Panel
public $showContactPanel = false;
     public $contactInfo = [];
     public $contactMemories = [];
     public $contactRules = [];
     public $contactNotes = [];
     public $contactPanelTab = 'information';
     public $loadingContactSave = false;

    // Message History Count Control
    public $messagesToLoad = 50;
    public $hasMoreMessages = false;
    public $loadingMoreMessages = false;
    public $chatHistory = [];

    // Scheduling
    public $isScheduling = false;
    public $scheduleDate = null;
    public $scheduleTime = null;
    public $showScheduledPanel = false;
    public $editingScheduleId = null;
    public $editScheduleBody = '';
    public $editScheduleDate = '';
    public $editScheduleTime = '';
    public $pendingMessages = [];

    // Forward/Batch
    public $showForwardModal = false;
    public $forwardTargetConversationId = null;
    public $showBatchOps = false;
    public $selectedMessages = [];
    public $forwardContacts = [];

    // File/Audio
    public $showFileUpload = false;
    public $attachmentFile = null;
    public $audioFile = null;
    public $isRecording = false;

    // Emoji/Emoji Picker
    public $showEmojiPicker = false;

    public function bootTracksActionProgress(): void
    {
        $this->actionProgress = app(ActionProgressService::class);
    }

    #[On('echo:chats,MessageReceived')]
    public function updateMessages($event = null)
    {
        Log::info('NexusSoul: Real-time message event received for conversation: ' . ($event['conversationId'] ?? 'unknown'));
        // Component re-renders automatically, but we can also trigger a browser event for scrolling
        $this->dispatch('chatUpdated');
    }

    #[On('echo:presence,UserOnline')]
    public function updateOnlineUsers($data)
    {
        if ($data['conversation_id'] == $this->activeConversationId) {
            $this->onlineUsers = $data['users'] ?? [];
        }
    }

    #[On('ai-retry')]
    public function onAiRetry($data)
    {
        $this->dispatch('showToast',
            message: "Retrying... Model {$data['originalModel']} failed, trying {$data['fallbackModel']} (attempt {$data['attempt']})",
            type: 'warning'
        );
    }

    public function loadConversation($id)
    {
        $this->activeConversationId = $id;
        $this->engagementMode = 'manual'; 
        $this->updateEngagementMode();
        $this->chatHistory = []; // Reset history

        // Mark as read
        $conversation = Conversation::with('contact')->find($id);
        if ($conversation) {
            $conversation->markAsRead();
            $this->logAction('navigation', 'load_conversation', 'Loaded conversation #' . $id);
            
            // Sync last 50 messages immediately on open
            $this->syncRecentMessages($id);
        }
        
        // Clear message cache for previous conversation and load new one
        $this->clearMessagesCache($this->activeConversationId);
        
        $this->dispatch('chatUpdated');
        $this->dispatch('scrollToBottom');
    }

    protected function syncRecentMessages($id)
    {
        $conversation = Conversation::with('contact')->find($id);
        if (!$conversation || !$conversation->contact) return;

        $service = app(\App\Services\WhatsAppService::class);
        $wahaMessages = $service->getMessages($conversation->contact->phone_number);

        if (!empty($wahaMessages)) {
            $newCount = 0;
            // Process in reverse to maintain chronological order if needed, but SyncWhatsAppMessageJob handles deduplication
            foreach (array_reverse($wahaMessages) as $msg) {
                $exists = Message::where('remote_id', $msg['id'])->exists();
                if (!$exists) {
                    // Use sync dispatch for immediate UI update when opening a chat
                    \App\Jobs\SyncWhatsAppMessageJob::dispatchSync($msg, true);
                    $newCount++;
                }
            }
            if ($newCount > 0) {
                $this->logAction('sync', 'on_open', "Synced {$newCount} new messages for conversation #{$id}");
                $this->dispatch('chatUpdated');
            }
        }
    }

    public function updateEngagementMode()
    {
        if ($this->activeConversationId) {
            $conversation = Conversation::find($this->activeConversationId);
            if ($conversation && $conversation->contact) {
                $this->engagementMode = $conversation->contact->engagement_mode;
            }
        }
    }

public function setEngagementMode($mode)
     {
         if ($this->activeConversationId) {
             $conversation = Conversation::with('contact')->find($this->activeConversationId);
             if ($conversation && $conversation->contact) {
                 $conversation->contact->update(['engagement_mode' => $mode]);
                 $conversation->update(['current_mode' => $mode]);
                 $this->engagementMode = $mode;
             }
         }
     }

     // ====== CACHE MANAGEMENT ======
protected function clearConversationsCache()
      {
          // Clear all conversation-related caches for this user
          Cache::forget('nexus_contacts_' . auth()->id());
          $this->clearCacheKeysByPattern('nexus_conversations_' . auth()->id() . '*');
          // Also clear the messages cache when conversations change
          $this->clearCacheKeysByPattern('nexus_messages_' . auth()->id() . '*');
      }

     protected function clearMessagesCache($conversationId = null)
     {
         if ($conversationId) {
             $this->clearCacheKeysByPattern('nexus_messages_' . $conversationId . '*');
             Cache::forget('nexus_active_conversation_' . $conversationId);
         }
     }

     protected function clearReactionsCache($messageId = null)
     {
         if ($messageId) {
             Cache::forget('nexus_reactions_' . $messageId);
             $this->clearCacheKeysByPattern('nexus_user_reactions_' . $messageId . '*');
         }
     }

     protected function clearContactsCache($contactId = null)
     {
         Cache::forget('nexus_contacts_' . auth()->id());

         if ($contactId) {
             $this->clearCacheKeysByPattern('nexus_contact_' . $contactId . '*');
         }
     }

     protected function clearCacheKeysByPattern(string $pattern)
     {
         $prefix = Cache::getPrefix();
         $redis = Redis::connection();
         $cursor = 0;

         do {
             $result = $redis->scan($cursor, ['match' => $prefix . $pattern, 'count' => 1000]);
             if (!is_array($result) || empty($result[1])) {
                 break;
             }

             [$cursor, $keys] = $result;
             foreach ($keys as $key) {
                 Cache::forget(str_replace($prefix, '', $key));
             }
         } while ($cursor !== 0 && $cursor !== '0');
     }

     // ====== LOG PANEL SYSTEM ======
     public function logAction($category, $type, $message)
     {
         $this->logs[] = [
             'timestamp' => now()->toISOString(),
             'category' => $category,
             'type' => $type,
             'message' => $message,
         ];

         // Dispatch system log event for the progress bar
         event(new \App\Events\SystemLogEvent($message, 100, $category));
     }

     public function toggleLogPanel()
     {
         $this->showLogPanel = !$this->showLogPanel;
     }

     public function clearLogs()
     {
         $this->logs = [];
     }

     public function exportLogs()
     {
         $logData = json_encode($this->logs, JSON_PRETTY_PRINT);
         return response()->streamDownload(function () use ($logData) {
             echo $logData;
         }, 'nexus-logs-' . now()->format('Y-m-d-His') . '.json', ['Content-Type' => 'application/json']);
     }

     // ====== PROGRESS BAR ======
     public function showLoadingProgress($message, $step, $totalSteps)
     {
         $this->showProgress = true;
         $this->progressMessage = $message;
         $this->progressPercent = $totalSteps > 0 ? round(($step / $totalSteps) * 100) : 0;
         event(new SystemLogEvent($this->progressMessage, $this->progressPercent, 'navigation'));
     }

     public function hideLoadingProgress()
     {
         $this->showProgress = false;
         $this->progressPercent = 0;
         $this->progressMessage = '';
         event(new SystemLogEvent('Complete', 100, 'navigation'));
     }

public function syncHistory()
     {
         if (!$this->activeConversationId) return;

         $actionId = $this->startAction('contact_sync', 'Syncing conversation history');
         $this->loadingMessages = true;
         $this->showLoadingProgress('Syncing messages...', 0, 3);

         $conversation = Conversation::with('contact')->find($this->activeConversationId);
         if (!$conversation) {
             $this->hideLoadingProgress();
             $this->failAction($actionId, 'Conversation not found');
             return;
         }

         $this->showLoadingProgress('Fetching messages from WhatsApp...', 1, 3);
         $service = app(\App\Services\WhatsAppService::class);
         $wahaMessages = $service->getMessages($conversation->contact->phone_number);

         $this->showLoadingProgress('Saving messages...', 2, 3);
         $count = 0;
         foreach (array_reverse($wahaMessages) as $wm) {
             if (Message::where('remote_id', $wm['id'])->exists()) {
                 continue;
             }

             Message::create([
                 'conversation_id' => $conversation->id,
                 'remote_id' => $wm['id'],
                 'sender_type' => ($wm['fromMe'] ?? false) ? 'admin' : 'contact',
                 'body' => $wm['body'] ?? '',
                 'sent_at' => \Carbon\Carbon::parse($wm['timestamp'] ?? now()),
             ]);
             $count++;
         }

         $this->hideLoadingProgress();
         $this->completeAction($actionId);
         $this->loadingMessages = false;
         $this->dispatch('showToast', message: 'History synced from WhatsApp (' . $count . ' new)', type: 'success');
         MessageReceived::dispatch($this->activeConversationId);
         $this->logAction('sync', 'history', 'Synced ' . $count . ' messages for conversation #' . $conversation->id);
     }

    public function startQuote($messageId, $preview)
    {
        $this->replyingToId = $messageId;
        $this->replyingToPreview = $preview;
        $this->messageBody = '';
    }

    public function cancelQuote()
    {
        $this->replyingToId = null;
        $this->replyingToPreview = '';
    }

public function toggleSchedule()
     {
         $this->isScheduling = !$this->isScheduling;
         if ($this->isScheduling) {
             // Auto-fill with current time + 1 hour if not already set
             if (empty($this->scheduleDate)) {
                 $this->scheduleDate = now()->format('Y-m-d');
             }
             if (empty($this->scheduleTime)) {
                 $this->scheduleTime = now()->addHour()->format('H:i');
             }
         }
     }

public function scheduleMessage()
     {
         if (!$this->activeConversationId || empty(trim($this->messageBody))) {
             return;
         }

         $conversation = Conversation::with('contact')->find($this->activeConversationId);
         if (!$conversation) return;

         if (empty($this->scheduleDate) || empty($this->scheduleTime)) {
             $this->dispatch('showToast', message: 'Please select a date and time.', type: 'error');
             return;
         }

         $scheduledAt = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $this->scheduleDate . ' ' . $this->scheduleTime);
         if (!$scheduledAt || $scheduledAt->isPast()) {
             $this->dispatch('showToast', message: 'Invalid schedule time. Must be in the future.', type: 'error');
             return;
         }

         \App\Models\ScheduledMessage::create([
             'conversation_id' => $conversation->id,
             'user_id' => auth()->id(),
             'body' => $this->messageBody,
             'scheduled_at' => $scheduledAt,
             'status' => 'pending',
         ]);

         $this->messageBody = '';
         $this->isScheduling = false;
         $this->scheduleDate = null;
         $this->scheduleTime = null;
         $this->dispatch('showToast', message: "Message scheduled for {$scheduledAt->format('M j, Y H:i')}", type: 'success');
     }

    public function loadScheduledMessages()
    {
        $this->pendingMessages = \App\Models\ScheduledMessage::where('status', 'pending')
            ->where('scheduled_at', '>', now())
            ->with('conversation.contact')
            ->orderBy('scheduled_at')
            ->get();
    }

    public function openScheduledPanel()
    {
        $this->loadScheduledMessages();
        $this->showScheduledPanel = true;
    }

    public function editScheduledMessage($id)
    {
        $msg = \App\Models\ScheduledMessage::find($id);
        if (!$msg || $msg->status !== 'pending') return;
        $this->editingScheduleId = $id;
        $this->editScheduleBody = $msg->body;
        $this->editScheduleDate = $msg->scheduled_at->format('Y-m-d');
        $this->editScheduleTime = $msg->scheduled_at->format('H:i');
    }

    public function saveScheduledEdit()
    {
        $msg = \App\Models\ScheduledMessage::find($this->editingScheduleId);
        if (!$msg || $msg->status !== 'pending') return;

        $scheduledAt = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $this->editScheduleDate . ' ' . $this->editScheduleTime);
        if (!$scheduledAt || $scheduledAt->isPast()) {
            $this->dispatch('showToast', message: 'Invalid schedule time', type: 'error');
            return;
        }

        $msg->update([
            'body' => $this->editScheduleBody,
            'scheduled_at' => $scheduledAt,
        ]);

        $this->editingScheduleId = null;
        $this->loadScheduledMessages();
        $this->dispatch('showToast', message: 'Scheduled message updated', type: 'success');
    }

    public function cancelScheduledMessage($id)
    {
        $msg = \App\Models\ScheduledMessage::find($id);
        if ($msg) {
            $msg->update(['status' => 'cancelled']);
            $this->loadScheduledMessages();
            $this->dispatch('showToast', message: 'Scheduled message cancelled', type: 'warning');
        }
    }

    // ====== STAR / FAVORITE MESSAGES ======
public function toggleStar($messageId)
     {
         $message = Message::find($messageId);
         if (!$message) return;

         $message->update(['is_starred' => !$message->is_starred]);
         MessageReceived::dispatch($message->conversation_id);
         $this->logAction('message', 'star', ($message->is_starred ? 'Starred' : 'Unstarred') . ' message #' . $messageId);
         $this->dispatch('showToast',
             message: $message->is_starred ? 'Message starred' : 'Star removed',
             type: 'success'
         );
     }

    // ====== FORWARD MESSAGES ======
public function openForwardModal(Message $message)
     {
         $this->showForwardModal = true;
         $this->selectedMessages = [$message->id];
         $this->loadContactsCache();
         $this->logAction('message', 'forward_open', 'Opened forward modal for message #' . $message->id);
     }

     public function openBatchForwardModal()
     {
         if (empty(array_filter($this->selectedMessages))) {
             $this->dispatch('showToast', message: 'Select messages first', type: 'warning');
             return;
         }
         $this->showForwardModal = true;
         $this->loadContactsCache();
         $this->logAction('message', 'forward_open', 'Opened batch forward modal with ' . count(array_filter($this->selectedMessages)) . ' messages');
     }

    public function forwardMessages()
    {
        if (!$this->forwardTargetConversationId) {
            $this->dispatch('showToast', message: 'Select a target conversation', type: 'warning');
            return;
        }

        $targetConv = Conversation::with('contact')->find($this->forwardTargetConversationId);
        if (!$targetConv || !$targetConv->contact) {
            $this->dispatch('showToast', message: 'Invalid target conversation', type: 'error');
            return;
        }

        foreach ($this->selectedMessages as $msgId) {
            $message = Message::find($msgId);
            if (!$message) continue;

            $forwardedMsg = Message::create([
                'conversation_id' => $targetConv->id,
                'sender_type' => 'admin',
                'body' => $message->body,
                'is_forwarded' => true,
                'forwarded_from' => $message->id,
                'is_approved' => true,
                'confidence_score' => 95,
                'sent_at' => now(),
            ]);

            \App\Jobs\SendWhatsAppMessage::dispatch(
                $targetConv->contact->phone_number,
                $message->body,
                'text',
                null,
                null,
                $forwardedMsg->id
            );
        }

$count = count($this->selectedMessages);
         $this->showForwardModal = false;
         $this->forwardTargetConversationId = null;
         $this->selectedMessages = [];
         $this->dispatch('showToast', message: $count . ' message(s) forwarded', type: 'success');
         MessageReceived::dispatch($targetConv->id);
         $this->logAction('message', 'forward', 'Forwarded ' . $count . ' message(s) to conversation #' . $targetConv->id);
    }

    // ====== EDIT SENT MESSAGES ======
    public function openEditModal($messageId)
    {
        $message = Message::find($messageId);
        if (!$message || $message->sender_type !== 'admin' || $message->remote_id) {
            $this->dispatch('showToast', message: 'Only unsent local admin messages can be edited', type: 'warning');
            return;
        }

        $this->showEditModal = true;
        $this->editingMessageId = $messageId;
        $this->editingMessageBody = $message->body;
    }

    public function saveEdit()
    {
        $message = Message::find($this->editingMessageId);
        if (!$message || $message->sender_type !== 'admin') {
            return;
        }

        // Update the DB record (not yet sent to WhatsApp)
        $message->update([
            'edited_body' => $this->editingMessageBody,
            'is_edited' => true,
        ]);

        // Also update the message body used for display
        // Store original in body, edited version in edited_body
        // We swap: body becomes edited, keeping the original in edited_body
        // Actually let's update body directly since not sent yet
        $message->update(['body' => $this->editingMessageBody]);

        $this->showEditModal = false;
        $this->editingMessageId = null;
        $this->editingMessageBody = '';
        $this->dispatch('showToast', message: 'Message edited successfully', type: 'success');
        MessageReceived::dispatch($message->conversation_id);
        $this->logAction('message', 'edit', 'Edited message #' . $message->id);
    }

    // ====== BLOCK / UNBLOCK CONTACT ======
public function toggleBlockContact()
     {
         if (!$this->activeConversationId) return;

         $conversation = Conversation::with('contact')->find($this->activeConversationId);
         if (!$conversation || !$conversation->contact) return;

         $contact = $conversation->contact;

         if ($contact->is_blocked) {
             $contact->unblock();
             $this->logAction('contact', 'unblock', 'Unblocked ' . $contact->name);
             $this->dispatch('showToast', message: 'Contact unblocked', type: 'success');
         } else {
             $contact->block();
             $this->logAction('contact', 'block', 'Blocked ' . $contact->name);
             $this->dispatch('showToast', message: 'Contact blocked and conversation archived', type: 'warning');
         }
     }

    // ====== MUTE / UNMUTE NOTIFICATIONS ======
public function toggleMute()
     {
         if (!$this->activeConversationId) return;

         $conversation = Conversation::with('contact')->find($this->activeConversationId);
         if (!$conversation || !$conversation->contact) return;

         $contact = $conversation->contact;

         if ($contact->notifications_muted) {
             $contact->unmute();
             $this->logAction('contact', 'unmute', 'Unmuted ' . $contact->name);
             $this->dispatch('showToast', message: 'Notifications unmuted', type: 'success');
         } else {
             $contact->mute();
             $this->logAction('contact', 'mute', 'Muted ' . $contact->name);
             $this->dispatch('showToast', message: 'Notifications muted', type: 'info');
         }
     }

    // ====== PIN / UNPIN CONVERSATION ======
public function togglePin()
     {
         if (!$this->activeConversationId) return;

         $conversation = Conversation::find($this->activeConversationId);
         if (!$conversation) return;

         if ($conversation->is_pinned) {
             $conversation->unpin();
             $this->logAction('conversation', 'unpin', 'Unpinned conversation #' . $conversation->id);
             $this->dispatch('showToast', message: 'Conversation unpinned', type: 'info');
         } else {
             $conversation->pin();
             $this->logAction('conversation', 'pin', 'Pinned conversation #' . $conversation->id);
             $this->dispatch('showToast', message: 'Conversation pinned', type: 'success');
         }
     }

    // ====== ARCHIVE / UNARCHIVE ======
public function toggleArchive()
     {
         if (!$this->activeConversationId) return;

         $conversation = Conversation::find($this->activeConversationId);
         if (!$conversation) return;

         if ($conversation->status === 'archived') {
             $conversation->unarchive();
             $this->logAction('conversation', 'unarchive', 'Unarchived conversation #' . $conversation->id);
             $this->dispatch('showToast', message: 'Conversation unarchived', type: 'success');
         } else {
             $conversation->archive();
             $this->logAction('conversation', 'archive', 'Archived conversation #' . $conversation->id);
             $this->dispatch('showToast', message: 'Conversation archived', type: 'info');
         }
     }

    // ====== MARK AS UNREAD ======
public function markAsUnread()
     {
         if (!$this->activeConversationId) return;

         $conversation = Conversation::find($this->activeConversationId);
         if ($conversation) {
             $conversation->update(['unread_count' => ($conversation->unread_count + 1)]);
             $this->logAction('conversation', 'mark_unread', 'Marked conversation #' . $conversation->id . ' as unread');
             $this->dispatch('showToast', message: 'Marked as unread', type: 'info');
         }
     }

    // ====== CLEAR CHAT HISTORY ======
public function clearChatHistory()
     {
         if (!$this->activeConversationId) return;

         Message::where('conversation_id', $this->activeConversationId)->delete();
         $this->logAction('conversation', 'clear_history', 'Cleared chat history for conversation #' . $this->activeConversationId);
         $this->dispatch('showToast', message: 'Chat history cleared', type: 'warning');
         MessageReceived::dispatch($this->activeConversationId);
     }

// ====== EXPORT CHAT TRANSCRIPT ======
     public function exportTranscript()
     {
         if (!$this->activeConversationId) return;

         $conversation = Conversation::with('contact')->find($this->activeConversationId);
         if (!$conversation) return;

         $lines = [];
         $lines[] = 'Chat Transcript: ' . ($conversation->contact->name ?? $conversation->contact->phone_number);
         $lines[] = 'Generated: ' . now()->format('Y-m-d H:i:s');
         $lines[] = str_repeat('-', 50);

         foreach ($conversation->messages()->orderBy('sent_at', 'asc')->get() as $msg) {
             $sender = $msg->sender_type === 'admin' ? 'You' : ($msg->sender_type === 'agent' ? 'AI' : ($conversation->contact->getDisplayNameAttribute() ?? 'Unknown'));
             $lines[] = '[' . $msg->sent_at?->format('Y-m-d H:i') . '] ' . $sender . ': ' . $msg->body;
         }

         $content = implode("\n", $lines);
         $filename = 'transcript-' . $conversation->contact->phone_number . '-' . now()->format('Y-m-d-His') . '.txt';

         return response()->streamDownload(function () use ($content) {
             echo $content;
         }, $filename, ['Content-Type' => 'text/plain']);
     }

    // ====== MESSAGE REACTIONS (per-user) ======
public function toggleReaction($messageId, $emoji = '👍')
     {
         $message = Message::find($messageId);
         if (!$message) return;

         $userId = Auth::id();
         if (!$userId) return;

         $existing = MessageReaction::where('message_id', $messageId)
             ->where('user_id', $userId)
             ->where('emoji', $emoji)
             ->first();

         if ($existing) {
             $existing->delete();
         } else {
             MessageReaction::create([
                 'message_id' => $messageId,
                 'user_id' => $userId,
                 'emoji' => $emoji,
             ]);
         }

        // Clear reaction caches
        $this->clearReactionsCache($messageId);

        MessageReceived::dispatch($message->conversation_id);
        $this->logAction('message', 'reaction', ($existing ? 'Removed' : 'Added') . " reaction '$emoji' on message #$messageId");
    }
    public function uploadAttachment()
    {
        if (!$this->activeConversationId || !$this->showFileUpload) return;

        $this->validate([
            'attachmentFile' => 'required|file|max:10240|mimes:jpg,jpeg,png,gif,pdf,doc,docx,txt,zip,mp4,mp3,wav,ogg',
        ]);

        $path = $this->attachmentFile->store('attachments', 'public');
        $message = Message::create([
            'conversation_id' => $this->activeConversationId,
            'sender_type' => 'admin',
            'body' => $this->attachmentFile->getClientOriginalName(),
            'attachment_url' => Storage::url($path),
            'attachment_type' => $this->attachmentFile->getMimeType(),
            'attachment_name' => $this->attachmentFile->getClientOriginalName(),
            'attachment_size' => $this->attachmentFile->getSize(),
            'is_approved' => true,
            'confidence_score' => 95,
            'sent_at' => now(),
        ]);

        $conversation = Conversation::find($this->activeConversationId);
        if ($conversation) {
            $conversation->update(['last_message_at' => now()]);
            \App\Jobs\SendWhatsAppMessage::dispatch(
                $conversation->contact->phone_number,
                null,
                str_starts_with($this->attachmentFile->getMimeType(), 'image') ? 'image' : 'file',
                Storage::url($path),
                $this->attachmentFile->getClientOriginalName(),
                $message->id
            );
        }

$this->showFileUpload = false;
         $this->logAction('message', 'file_upload', 'Uploaded file "' . $this->attachmentFile->getClientOriginalName() . '"');
         $this->dispatch('showToast', message: 'File attached and sent', type: 'success');
        MessageReceived::dispatch($this->activeConversationId);
    }

    // ====== AUDIO MESSAGE RECORDING ======
    public function startRecording()
    {
        $this->isRecording = true;
    }

    public function stopRecording()
    {
        $this->isRecording = false;
    }

    public function uploadAudioMessage()
    {
        if (!$this->activeConversationId || !$this->isRecording) return;

        $this->validate([
            'audioFile' => 'required|file|max:20480|mimes:mp3,wav,ogg,m4a',
        ]);

        $path = $this->audioFile->store('audio', 'public');
        $message = Message::create([
            'conversation_id' => $this->activeConversationId,
            'sender_type' => 'admin',
            'body' => '[Voice Message]',
            'attachment_url' => Storage::url($path),
            'attachment_type' => 'audio',
            'attachment_name' => $this->audioFile->getClientOriginalName(),
            'attachment_size' => $this->audioFile->getSize(),
            'is_approved' => true,
            'confidence_score' => 95,
            'sent_at' => now(),
        ]);

        $conversation = Conversation::find($this->activeConversationId);
        if ($conversation) {
            $conversation->update(['last_message_at' => now()]);
            \App\Jobs\SendWhatsAppMessage::dispatch(
                $conversation->contact->phone_number,
                null,
                'file',
                Storage::url($path),
                'voice-note.ogg',
                $message->id
            );
        }

$this->isRecording = false;
         $this->logAction('message', 'voice_record', 'Sent voice message in conversation #' . $this->activeConversationId);
         $this->dispatch('showToast', message: 'Voice message sent', type: 'success');
        MessageReceived::dispatch($this->activeConversationId);
    }

    // ====== BATCH OPERATIONS ======
public function toggleBatchMode()
     {
         $this->showBatchOps = !$this->showBatchOps;
         if ($this->showBatchOps) {
             $this->selectedMessages = [];
         }
         $this->logAction('batch', 'toggle', $this->showBatchOps ? 'Entered batch mode' : 'Exited batch mode');
     }

     public function toggleMessageSelection($messageId)
     {
         if (in_array($messageId, $this->selectedMessages)) {
             $this->selectedMessages = array_diff($this->selectedMessages, [$messageId]);
         } else {
             $this->selectedMessages[] = $messageId;
         }
     }

     public function batchDelete()
     {
         if (empty(array_filter($this->selectedMessages))) {
             $this->dispatch('showToast', message: 'No messages selected', type: 'warning');
             return;
         }

         $count = count(array_filter($this->selectedMessages));
         Message::whereIn('id', $this->selectedMessages)->delete();
         $this->selectedMessages = [];
         $this->showBatchOps = false;
         $this->dispatch('showToast', message: $count . ' selected messages deleted', type: 'warning');
         MessageReceived::dispatch($this->activeConversationId);
         $this->logAction('batch', 'delete', 'Deleted ' . $count . ' selected messages');
     }

    public function batchForward()
    {
        if (empty(array_filter($this->selectedMessages))) {
            $this->dispatch('showToast', message: 'No messages selected', type: 'warning');
            return;
        }
        $this->logAction('batch', 'forward_open', 'Opened batch forward with ' . count(array_filter($this->selectedMessages)) . ' messages');
        $this->showForwardModal = true;
        $this->loadContactsCache();
    }

    // ====== THEME TOGGLE ======
    public function toggleDarkMode()
    {
        $this->darkMode = !$this->darkMode;
        $this->dispatch('themeChanged', dark: $this->darkMode);
}

// ====== READ RECEIPTS TOGGLE (kept in original location for wire:model compatibility)
     public function markReadReceipt($messageId)
    {
        $userId = Auth::id();
        if (!$userId) return;

        \App\Models\ReadReceipt::updateOrCreate(
            ['message_id' => $messageId, 'user_id' => $userId],
            ['read_at' => now()]
        );
    }

    public function updated($propertyName, $value)
    {
        // Reset messages when filters or conversation changes
        $filterProperties = ['conversationSearch', 'messageSearch', 'filterSenderType', 'filterHasReactions', 'filterHasErrors', 'dateFrom', 'dateTo'];
        if (in_array($propertyName, $filterProperties)) {
            $this->chatHistory = [];
        }
        
        // Reset messages when changing conversation or its filters
        if ($propertyName === 'activeConversationId') {
            $this->chatHistory = [];
        }
        
        // Optional: auto-reload when batch size changes
        if ($propertyName === 'messagesToLoad') {
            // Reset and reload with new batch size
            $this->chatHistory = [];
            // Note: We don't auto-trigger loadMoreMessages here to avoid unnecessary loading
            // User will click "Load More" to get messages with new batch size
        }
    }

    // ====== SEND MESSAGE ======
    public function sendMessage()
    {
        if (!$this->activeConversationId || empty(trim($this->messageBody))) {
            return;
        }

        $conversation = Conversation::with('contact')->find($this->activeConversationId);
        if (!$conversation) return;

        $confidence = 95;
        $msg = Message::create([
            'conversation_id' => $this->activeConversationId,
            'sender_type' => 'admin',
            'body' => $this->messageBody,
            'parent_message_id' => $this->replyingToId ?: null,
            'is_approved' => true,
            'confidence_score' => $confidence,
            'sent_at' => now(),
        ]);

        $conversation->update(['last_message_at' => now()]);
        $this->cancelQuote();

        \App\Jobs\SendWhatsAppMessage::dispatch(
            $conversation->contact->phone_number,
            $this->messageBody,
            'text',
            null,
            null,
            $msg->id
        );

MessageReceived::dispatch($this->activeConversationId);
          $this->messageBody = '';

          // Clear caches for this conversation
          $this->clearMessagesCache($this->activeConversationId);
          $this->clearConversationsCache();

          // Emit typing stop
          $this->dispatch('userStoppedTyping');

          $this->logAction('message', 'send', 'Sent message in conversation #' . $this->activeConversationId);
      }

// ====== TYPING INDICATOR ======
     public function updatedMessageBody()
     {
         if ($this->messageBody !== '') {
             $this->dispatch('userTyping', [
                 'conversation_id' => $this->activeConversationId,
                 'user_id' => Auth::id(),
                 'user_name' => Auth::user()?->name ?? 'Admin',
             ]);
         }
     }

    // ====== WEBSOCKET LISTENERS ======
    #[On('user-typing')]
    public function showTypingIndicator($data)
    {
        if ($data['conversation_id'] == $this->activeConversationId && $data['user_id'] != Auth::id()) {
            $this->isTyping = true;
            $this->dispatch('showToast', message: $data['user_name'] . ' is typing...', type: 'info');
        }
    }

    #[On('user-stopped-typing')]
    public function hideTypingIndicator()
    {
        $this->isTyping = false;
    }

    // ====== LINK PREVIEW ======
    public function checkLinkPreview()
    {
        $urls = $this->extractUrls($this->messageBody);
        if (!empty($urls)) {
            $this->showLinkPreview = true;
        }
    }

    protected function extractUrls(string $text): array
    {
        preg_match_all('/https?:\/\/[^\s]+/', $text, $matches);
        return $matches[0] ?? [];
    }

    public function parseLinkPreview($url)
    {
        try {
            $response = Http::timeout(5)->get($url);
            if ($response->successful()) {
                $html = $response->body();
                $ogTitle = $this->extractMetaTag($html, 'og:title');
                $ogDesc = $this->extractMetaTag($html, 'og:description');
                $ogImage = $this->extractMetaTag($html, 'og:image');
                return [
                    'url' => $url,
                    'title' => $ogTitle,
                    'description' => $ogDesc,
                    'image' => $ogImage,
                ];
            }
        } catch (\Exception $e) {
            // Silently fail
        }
        return null;
    }

    protected function extractMetaTag(string $html, string $property): ?string
    {
        if (preg_match('/<meta[^>]+property=["\']' . preg_quote($property, '/') . '"[^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
            return $m[1];
        }
        if (preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $m)) {
            return $m[1];
        }
        return null;
    }

    // ====== MESSAGE HISTORY COUNT / PAGINATION ======
     public function loadMoreMessages()
     {
         if (!$this->activeConversationId || $this->loadingMoreMessages) return;

         $this->loadingMoreMessages = true;
         $actionId = $this->startAction('message_fetch', 'Loading more messages');

         $conversation = Conversation::with('contact')->find($this->activeConversationId);
         if (!$conversation) {
             $this->loadingMoreMessages = false;
             return;
         }

         $skip = is_array($this->chatHistory) ? count($this->chatHistory) : 0;
         $messagesQuery = Message::where('conversation_id', $this->activeConversationId)
             ->with('parent')
             ->withCount('readReceipts');

         if ($this->filterSenderType !== 'all') {
             $messagesQuery->where('sender_type', $this->filterSenderType);
         }
         if ($this->filterHasReactions) {
             $messagesQuery->whereNotNull('reactions')->where('reactions', '!=', '[]');
         }
         if ($this->filterHasErrors) {
             $messagesQuery->where('is_error', true);
         }
         if ($this->messageSearch) {
             $messagesQuery->where(function($q) {
                 $q->where('body', 'like', '%' . $this->messageSearch . '%')
                   ->orWhere('edited_body', 'like', '%' . $this->messageSearch . '%');
             });
         }
         if ($this->dateFrom) {
             $messagesQuery->where('sent_at', '>=', \Carbon\Carbon::parse($this->dateFrom)->startOfDay());
         }
         if ($this->dateTo) {
             $messagesQuery->where('sent_at', '<=', \Carbon\Carbon::parse($this->dateTo)->endOfDay());
         }

         $newMessages = $messagesQuery->orderBy('sent_at', 'desc')
             ->skip($skip)
             ->limit($this->messagesToLoad)
             ->get()
             ->reverse();

         $userId = auth()->id();
         $newMessages = $newMessages->map(function ($msg) use ($userId) {
             $counts = \App\Models\MessageReaction::where('message_id', $msg->id)
                 ->selectRaw('emoji, COUNT(*) as count')
                 ->groupBy('emoji')
                 ->pluck('count', 'emoji')
                 ->toArray();

             $userReacted = [];
             if ($userId) {
                 $userReacted = \App\Models\MessageReaction::where('message_id', $msg->id)
                     ->where('user_id', $userId)
                     ->pluck('emoji')
                     ->mapWithKeys(fn ($emoji) => [$emoji => true])
                     ->toArray();
             }

             $msg->reactionCounts = $counts;
             $msg->userReacted = $userReacted;
             return $msg;
         });

         if ($this->chatHistory instanceof \Illuminate\Support\Collection) {
             $this->chatHistory = $this->chatHistory->concat($newMessages);
         } else {
             $this->chatHistory = $newMessages;
         }

         $this->messagesToLoad = $this->chatHistory->count();
         $this->hasMoreMessages = count($newMessages) >= 50;
         $this->loadingMoreMessages = false;

         $this->completeAction($actionId);
         $this->logAction('message', 'load_more', 'Loaded ' . count($newMessages) . ' more messages');
     }

     public function setMessagesToLoad($count)
     {
         $count = max(10, min(200, (int) $count));
         $this->messagesToLoad = $count;
     }

    public function loadAllMessages()
    {
        if (!$this->activeConversationId) return;

        $conversation = Conversation::find($this->activeConversationId);
        $totalCount = $conversation ? $conversation->messages()->count() : 0;

        if ($totalCount > 500) {
            $this->dispatch('showToast', message: 'This conversation has ' . $totalCount . ' messages. Consider using filters instead.', type: 'warning');
            return;
        }

        $this->messagesToLoad = $totalCount;
        $this->chatHistory = [];
        $this->loadMoreMessages();
        $this->hasMoreMessages = false; // Loaded everything
    }

// ====== CONTACT CONTROL PANEL ======
      public function openContactPanelForConversation($id)
      {
          $this->loadConversation($id);
          $this->openContactPanel();
      }

      public function openContactPanel()
      {
          if (!$this->activeConversationId) return;

          $conversation = Conversation::with('contact')->find($this->activeConversationId);
          if (!$conversation || !$conversation->contact) return;

         $contact = $conversation->contact;

         $this->contactInfo = [
             'name' => $contact->name,
             'phone_number' => $contact->phone_number,
             'secondary_phone' => $contact->secondary_phone,
             'email' => $contact->email,
             'engagement_mode' => $contact->engagement_mode,
             'sensitivity_level' => $contact->sensitivity_level,
         ];

         $this->contactMemories = is_array($contact->memories) ? $contact->memories : [];
         $this->contactRules = is_array($contact->rules) ? $contact->rules : [];
         $this->contactNotes = is_array($contact->notes) ? $contact->notes : [];

         $this->showContactPanel = true;
         $this->contactPanelTab = 'information';
         $this->logAction('contact', 'panel_open', 'Opened contact panel for ' . ($contact->name ?? $contact->phone_number));
     }

     public function closeContactPanel()
     {
         $this->showContactPanel = false;
         $this->contactInfo = [];
         $this->contactMemories = [];
         $this->contactRules = [];
         $this->contactNotes = [];
     }

public function saveContactPanel()
      {
          if (!$this->activeConversationId) return;

          $conversation = Conversation::with('contact')->find($this->activeConversationId);
          if (!$conversation || !$conversation->contact) return;

          $this->loadingContactSave = true;

          $contact = $conversation->contact;

          // Consolidate all updates into a single save to avoid race conditions and extra queries
          $contact->update([
              'name' => $this->contactInfo['name'] ?? '',
              'secondary_phone' => $this->contactInfo['secondary_phone'] ?? null,
              'email' => $this->contactInfo['email'] ?? null,
              'engagement_mode' => $this->contactInfo['engagement_mode'] ?? 'manual',
              'sensitivity_level' => $this->contactInfo['sensitivity_level'] ?? 'low',
              'memories' => is_array($this->contactMemories) ? $this->contactMemories : [],
              'rules' => is_array($this->contactRules) ? $this->contactRules : [],
              'notes' => is_array($this->contactNotes) ? $this->contactNotes : [],
]);

           // Sync the conversation's current_mode if engagement_mode changed
           $newMode = $this->contactInfo['engagement_mode'] ?? 'manual';
           if ($conversation->current_mode !== $newMode) {
               $conversation->update(['current_mode' => $newMode]);
           }

           $this->clearContactsCache();
           $this->showContactPanel = false;
           $this->loadingContactSave = false;
           $this->logAction('contact', 'panel_save', 'Saved contact panel for ' . ($contact->name ?? $contact->phone_number));
           $this->dispatch('showToast', message: 'Contact details saved', type: 'success');
      }

      public function setContactPanelTab($tab)
     {
         $this->contactPanelTab = $tab;
     }

     public function addContactMemory()
     {
         $this->contactMemories[] = ['text' => '', 'date' => now()->toDateString()];
     }

     public function removeContactMemory($index)
     {
         unset($this->contactMemories[$index]);
         $this->contactMemories = array_values($this->contactMemories);
     }

     public function addContactRule()
     {
         $this->contactRules[] = ['text' => '', 'priority' => 'medium'];
     }

     public function removeContactRule($index)
     {
         unset($this->contactRules[$index]);
         $this->contactRules = array_values($this->contactRules);
     }

     public function addContactNote()
     {
         $this->contactNotes[] = ['text' => '', 'date' => now()->toDateString()];
     }

     public function removeContactNote($index)
     {
         unset($this->contactNotes[$index]);
         $this->contactNotes = array_values($this->contactNotes);
     }

     // ====== CODE SNIPPET DETECTION ======
    public function detectCodeBlocks($text)
    {
        $blocks = [];
        if (preg_match_all('/```(\w+)?\n([\s\S]*?)```/', $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $match) {
                $blocks[] = ['lang' => $match[1] ?? 'text', 'code' => $match[2]];
            }
        }
        return $blocks;
    }

    public function selectSuggestion($suggestion)
    {
        $this->messageBody = $suggestion;
    }

    public function toggleEmojiPicker()
    {
        $this->showEmojiPicker = !$this->showEmojiPicker;
    }

    public function insertEmoji($emoji)
    {
        $this->messageBody .= $emoji;
        $this->showEmojiPicker = false;
    }

public function render()
    {
        // Cache conversations for 30 seconds to avoid repeated heavy queries
        $conversationsCacheKey = 'nexus_conversations_' . auth()->id() . '_' . $this->conversationsFilter . '_' . $this->conversationSearch;
        $conversations = Cache::remember($conversationsCacheKey, 30, function () {
            $query = Conversation::with(['contact', 'messages' => function($query) {
                $query->latest()->limit(1);
            }]);

            // Apply conversation filter
            if ($this->conversationsFilter === 'pinned') {
                $query->pinned();
            } elseif ($this->conversationsFilter === 'unread') {
                $query->unread();
            } elseif ($this->conversationsFilter === 'archived') {
                $query->archived();
            } // else 'all' — no status filter

            // Search conversations by contact name or phone
            if ($this->conversationSearch) {
                $query->whereHas('contact', function($q) {
                    $q->where('name', 'like', '%' . $this->conversationSearch . '%')
                      ->orWhere('phone_number', 'like', '%' . $this->conversationSearch . '%');
                });
            }

            return $query->orderBy('is_pinned', 'desc')
                    ->orderBy('last_message_at', 'desc')
                    ->get()
                    ->filter(function($conv) {
                        // Ensure conversation has a valid contact
                        return $conv->contact !== null;
                    });
        });
        $activeConversation = null;
        $messages = collect([]);
        $suggestions = null;

        if ($this->activeConversationId) {
            // Cache active conversation for 60 seconds
            $activeConvCacheKey = 'nexus_active_conversation_' . $this->activeConversationId;
            $activeConversation = Cache::remember($activeConvCacheKey, 60, function () {
                return Conversation::with('contact')->find($this->activeConversationId);
            });
            if ($activeConversation) {
                // Cache messages with reactions for 10 seconds (shorter for dynamic content)
                $messagesCacheKey = 'nexus_messages_' . $this->activeConversationId . '_' . $this->messagesToLoad . '_' .
                                   $this->filterSenderType . '_' . $this->filterHasReactions . '_' . $this->filterHasErrors . '_' .
                                   md5($this->messageSearch . $this->dateFrom . $this->dateTo);

                $messagesRaw = Cache::remember($messagesCacheKey, 10, function () {
                    $messagesQuery = Message::where('conversation_id', $this->activeConversationId)
                        ->with('parent')
                        ->withCount('readReceipts');

                    if ($this->filterSenderType !== 'all') {
                        $messagesQuery->where('sender_type', $this->filterSenderType);
                    }
                    if ($this->filterHasReactions) {
                        $messagesQuery->whereNotNull('reactions')->where('reactions', '!=', '[]');
                    }
                    if ($this->filterHasErrors) {
                        $messagesQuery->where('is_error', true);
                    }
                    if ($this->messageSearch) {
                        $messagesQuery->where(function($q) {
                            $q->where('body', 'like', '%' . $this->messageSearch . '%')
                              ->orWhere('edited_body', 'like', '%' . $this->messageSearch . '%');
                        });
                    }
                    if ($this->dateFrom) {
                        $messagesQuery->where('sent_at', '>=', \Carbon\Carbon::parse($this->dateFrom)->startOfDay());
                    }
                    if ($this->dateTo) {
                        $messagesQuery->where('sent_at', '<=', \Carbon\Carbon::parse($this->dateTo)->endOfDay());
                    }

                    return $messagesQuery->orderBy('sent_at', 'desc')
                        ->orderBy('id', 'desc')
                        ->limit($this->messagesToLoad)
                        ->get()
                        ->reverse()
                        ->values();
                });

                $this->chatHistory = $messagesRaw;

                // Process reactions (cache this too if performance is still an issue)
                $userId = auth()->id();
                $messages = $messagesRaw->map(function ($msg) use ($userId) {
                    $reactionCacheKey = 'nexus_reactions_' . $msg->id;
                    $counts = Cache::remember($reactionCacheKey, 30, function () use ($msg) {
                        return \App\Models\MessageReaction::where('message_id', $msg->id)
                            ->selectRaw('emoji, COUNT(*) as count')
                            ->groupBy('emoji')
                            ->pluck('count', 'emoji')
                            ->toArray();
                    });

                    $userReacted = [];
                    if ($userId) {
                        $userReactionCacheKey = 'nexus_user_reactions_' . $msg->id . '_' . $userId;
                        $userReacted = Cache::remember($userReactionCacheKey, 30, function () use ($msg, $userId) {
                            return \App\Models\MessageReaction::where('message_id', $msg->id)
                                ->where('user_id', $userId)
                                ->pluck('emoji')
                                ->mapWithKeys(fn ($emoji) => [$emoji => true])
                                ->toArray();
                        });
                    }

                    $msg->reactionCounts = $counts;
                    $msg->userReacted = $userReacted;
                    return $msg;
                });

                if ($activeConversation->contact->engagement_mode === 'copilot') {
                    $suggestions = \App\Models\CopilotSuggestion::where('conversation_id', $this->activeConversationId)
                        ->latest()
                        ->first();
                }
            }
        }

        return view('livewire.nexus-web', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'renderMessages' => $messages,
            'suggestions' => $suggestions,
        ]);
    }
}