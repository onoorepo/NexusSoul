<div class="flex h-[600px] bg-[#0b0e14] text-gray-300 font-sans overflow-hidden relative rounded-2xl border border-gray-800 shadow-2xl">
    <!-- Non-blocking initial loader (no Alpine.js dependency) -->
    <div id="nexus-initial-loader"
         class="absolute inset-0 bg-[#0b0e14] z-50 flex items-center justify-center rounded-2xl opacity-100 transition-opacity duration-300">
        <div class="flex flex-col items-center gap-4">
            <div class="w-12 h-12 border-4 border-blue-500/30 border-t-blue-500 rounded-full animate-spin"></div>
            <span class="text-sm text-gray-500 animate-pulse">Loading Nexus Web...</span>
        </div>
    </div>

    <!-- Left Sidebar -->
    <div class="w-1/3 border-r border-gray-800 flex flex-col overflow-hidden bg-[#0f121a]">
            <div class="p-4 border-b border-gray-800 bg-[#0b0e14]">
                <h2 class="text-xl font-bold text-white tracking-wider uppercase">Nexus Conversations</h2>
                 <div class="mt-2">
                     <label class="sr-only" for="conversation-search">Search conversations</label>
                     <input id="conversation-search" type="text" placeholder="Search contacts..." wire:model.live.debounce.300ms="conversationSearch" class="w-full bg-gray-900 border border-gray-800 rounded-lg py-2 px-4 text-sm focus:outline-none focus:border-blue-500 transition-colors" aria-label="Search conversations">
                 </div>
            </div>
            <div class="flex gap-1 p-2 border-b border-gray-800/50">
                  @foreach(['all' => 'All', 'pinned' => 'Pinned', 'unread' => 'Unread'] as $key => $label)
                      <button wire:click="$set('conversationsFilter', '{{ $key }}')" class="px-3 py-1 rounded text-[10px] font-bold uppercase transition-all {{ $conversationsFilter === $key ? 'bg-blue-600/20 text-blue-400 border border-blue-500/30' : 'text-gray-500 hover:text-gray-300 hover:bg-gray-800/50' }}">{{ $label }}</button>
                  @endforeach
                  <!-- Scheduled Messages Toggle -->
                  <button wire:click="openScheduledPanel" class="text-[10px] text-gray-400 hover:text-white">
                      📅 Scheduled ({{ isset($pendingMessages) ? count($pendingMessages) : 0 }})
                  </button>
                  <!-- Progress Bar -->
                  <div class="w-full"
                       x-data="{
                           showProgress: @js($showProgress),
                           progressPercent: @js($progressPercent),
                           progressMessage: @js($progressMessage)
                       }"
                       x-show="showProgress">
                      <div class="flex items-center gap-2 text-[10px] text-gray-400">
                          <span class="flex-1 truncate" x-text="progressMessage"></span>
                          <span class="text-blue-400 font-mono" x-text="progressPercent + '%'"></span>
                      </div>
                      <div class="w-full bg-gray-800 rounded-full h-1 mt-1 overflow-hidden">
                          <div class="h-full bg-gradient-to-r from-blue-500 to-purple-500 rounded-full transition-all duration-300"
                               x-bind:style="'width: ' + progressPercent + '%'"></div>
                      </div>
                  </div>
              </div>
           <div class="flex-1 overflow-y-auto">
@forelse($conversations as $conv)
                    <div wire:click="loadConversation({{ $conv->id }})" class="flex items-center gap-4 p-4 cursor-pointer hover:bg-gray-800/50 transition-all border-b border-gray-800/30 {{ $activeConversationId == $conv->id ? 'bg-blue-500/10 border-l-4 border-l-blue-500' : '' }}">
                        <div class="relative">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-gray-700 to-gray-800 flex items-center justify-center border border-gray-700 text-white font-bold">{{ substr($conv->contact->name ?? $conv->contact->phone_number, 0, 1) }}</div>
                            <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full border-2 border-[#0f121a] {{ $conv->contact->engagement_mode == 'auto' ? 'bg-green-500' : ($conv->contact->engagement_mode == 'copilot' ? 'bg-purple-500' : ($conv->contact->engagement_mode == 'gatekeeper' ? 'bg-blue-500' : 'bg-yellow-500')) }}"></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-baseline">
                                <h3 class="font-bold text-white truncate">{{ $conv->contact->name ?: $conv->contact->phone_number }}</h3>
                                <span class="text-[10px] text-gray-500">{{ $conv->last_message_at?->diffForHumans(['short' => true]) }}</span>
                            </div>
                            <div class="flex justify-between items-center mt-1">
                                <p class="text-xs text-gray-400 truncate w-2/3 italic">
                                    @if($conv->messages->first()?->sender_type == 'admin') <span class="text-blue-400">You:</span> @elseif($conv->messages->first()?->sender_type == 'agent') <span class="text-purple-400">AI:</span> @endif
                                    {{ $conv->messages->first()?->body ?? 'No messages yet' }}
                                </p>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-tighter {{ $conv->contact->engagement_mode == 'auto' ? 'bg-green-500/10 text-green-500' : ($conv->contact->engagement_mode == 'copilot' ? 'bg-purple-500/10 text-purple-500' : ($conv->contact->engagement_mode == 'gatekeeper' ? 'bg-blue-500/10 text-blue-500' : 'bg-yellow-500/10 text-yellow-500')) }}">{{ $conv->contact->engagement_mode }}</span>
                            </div>
                        </div>
                        <button wire:click.stop="openContactPanelForConversation({{ $conv->id }})" class="p-1 bg-gray-800 hover:bg-gray-700 text-gray-500 hover:text-white rounded transition-all self-start" title="Manage Contact">⚙️</button>
                    </div>
                @empty
                    @if(!$conversations)
                    <!-- Skeleton loaders for conversations -->
                    <div class="space-y-2 p-4">
                        <div class="flex items-center gap-4 p-4 bg-gray-800/30 rounded-lg animate-pulse">
                            <div class="w-12 h-12 rounded-full bg-gray-700"></div>
                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="h-4 bg-gray-700 rounded w-1/3"></div>
                                <div class="h-3 bg-gray-700 rounded w-1/2"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 p-4 bg-gray-800/30 rounded-lg animate-pulse">
                            <div class="w-12 h-12 rounded-full bg-gray-700"></div>
                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="h-4 bg-gray-700 rounded w-2/5"></div>
                                <div class="h-3 bg-gray-700 rounded w-1/3"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 p-4 bg-gray-800/30 rounded-lg animate-pulse">
                            <div class="w-12 h-12 rounded-full bg-gray-700"></div>
                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="h-4 bg-gray-700 rounded w-3/5"></div>
                                <div class="h-3 bg-gray-700 rounded w-1/4"></div>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="p-8 text-center text-gray-500 italic">
                        <p>No conversations found.</p>
                        <p class="text-xs mt-2">Start a chat from Nexus Live or ensure WhatsApp sync is active.</p>
                    </div>
                    @endif
                @endforelse
           </div>
    </div>

    <!-- Right Main Area -->
    <div class="flex-1 flex flex-col relative overflow-hidden bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')]">
        @if($activeConversation)
            <!-- Log Panel Toggle -->
            <div class="p-2 border-b border-gray-800 bg-[#0b0e14]/80 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <button wire:click="toggleLogPanel"
                            class="p-1 bg-gray-800 hover:bg-gray-700 text-gray-500 hover:text-white rounded transition-all"
                            title="View Logs">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 7h8m-4 0v8m4-8v8"/>
                        </svg>
                    </button>
                    @if(is_countable($logs) && count($logs) > 0)
                        <span class="text-xs bg-gray-700/50 px-1.5 py-0.5 rounded">{{ count($logs ) }}</span>
                    @endif
                </div>
<div class="flex items-center gap-1">
                     <button wire:click="togglePin" title="Pin/unpin" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-500 hover:text-amber-400 rounded transition-all" wire:loading.class="opacity-50 pointer-events-none"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v10a2 2 0 01-2 2H7a2 2 0 01-2-2V5z"/></svg></button>
                     <button wire:click="toggleArchive" title="Archive/unarchive" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-500 hover:text-blue-400 rounded transition-all" wire:loading.class="opacity-50 pointer-events-none"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/></svg></button>
                     <button wire:click="toggleMute" title="Mute/unmute" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-500 hover:text-yellow-400 rounded transition-all" wire:loading.class="opacity-50 pointer-events-none"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/></svg></button>
                     <button wire:click="syncHistory" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-500 hover:text-blue-400 rounded transition-all group" title="Sync" wire:loading.class="animate-spin text-blue-500"><svg class="h-3 w-3 text-gray-500 group-hover:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg></button>
                </div>
            </div>

            <!-- Log Panel -->
            @if($showLogPanel)
            <div class="px-4 pt-2 pb-1 border-b border-gray-800 bg-[#0b0e14]/50">
                <div class="flex justify-between items-center mb-2">
                    <h4 class="font-bold text-white text-sm">📋 System Logs</h4>
                    <div class="flex items-center gap-2">
                        <button wire:click="clearLogs"
                                class="p-1 text-xs text-red-500 hover:text-red-400 bg-gray-900/20 rounded hover:bg-gray-900/30"
                                title="Clear Logs">
                            🗑️
                        </button>
                        <button wire:click="exportLogs"
                                class="p-1 text-xs text-blue-500 hover:text-blue-400 bg-gray-900/20 rounded hover:bg-gray-900/30"
                                title="Export Logs">
                            📥
                        </button>
                    </div>
                </div>

                <!-- Log Filters -->
                <div class="flex flex-wrap gap-2 mb-2">
                    <div class="flex items-center gap-1">
                        <label class="text-[9px] text-gray-400">Category:</label>
                        <select wire:model="logFilterCategory"
                                class="bg-gray-900 border border-gray-800 rounded px-2 py-0.5 text-[9px] text-gray-300 focus:outline-none">
                            <option value="">All</option>
                            <option value="message">Message</option>
                            <option value="contact">Contact</option>
                            <option value="conversation">Conversation</option>
                            <option value="batch">Batch</option>
                            <option value="system">System</option>
                            <option value="sync">Sync</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-1">
                        <label class="text-[9px] text-gray-400">Type:</label>
                        <select wire:model="logFilterType"
                                class="bg-gray-900 border border-gray-800 rounded px-2 py-0.5 text-[9px] text-gray-300 focus:outline-none">
                            <option value="">All</option>
                            <option value="send">Send</option>
                            <option value="receive">Receive</option>
                            <option value="error">Error</option>
                            <option value="info">Info</option>
                        </select>
                    </div>
                    <p class="text-[10px] text-gray-500 font-mono">{{ $activeConversation->contact->phone_number }}</p>
                </div>

                <!-- Logs Display -->
                <div class="max-h-32 overflow-y-auto space-y-1">
                    @forelse($logs as $log)
                        @php
                            $filtered = (!$logFilterCategory || $log['category'] === $logFilterCategory) &&
                                       (!$logFilterType || $log['type'] === $logFilterType);
                        @endphp
                        @if($filtered)
                        <div class="text-[9px] text-gray-400 font-mono bg-gray-900/30 rounded px-2 py-1 border-l-2 border-{{ $log['category'] === 'error' ? 'red' : ($log['category'] === 'message' ? 'blue' : 'gray') }}-500">
                            <span class="text-gray-500">{{ \Carbon\Carbon::parse($log['timestamp'])->format('H:i:s') }}</span>
                            <span class="text-{{ $log['category'] === 'error' ? 'red' : ($log['category'] === 'message' ? 'blue' : 'gray') }}-400 font-bold">[{{ strtoupper($log['category']) }}]</span>
                            <span class="text-{{ $log['type'] === 'error' ? 'red' : 'gray' }}-300">{{ $log['message'] }}</span>
                        </div>
                        @endif
                    @empty
                        <div class="text-[9px] text-gray-600 italic text-center py-2">No logs yet</div>
                    @endforelse
                </div>
            </div>
            @endif

            <!-- Search & Filters Bar -->
            <div class="px-6 py-3 bg-[#0b0e14]/90 backdrop-blur border-b border-gray-800 flex flex-wrap gap-3 items-center">
                <div class="flex-1 min-w-[200px] relative">
                    <input type="text" wire:model.live.debounce.300ms="messageSearch" placeholder="Search messages..." class="w-full bg-gray-900 border border-gray-800 rounded-lg py-1.5 px-4 text-xs text-white focus:outline-none focus:border-blue-500 transition-all font-mono">
                    @if($messageSearch)<span class="absolute right-3 top-1/2 -translate-y-1/2 text-[9px] text-gray-500">{{ \App\Models\Message::where('conversation_id', $activeConversation->id)->where('body','like','%'.$messageSearch.'%')->count() }} matches</span>@endif
                </div>
                <div class="flex items-center gap-2">
                    <select wire:model="filterSenderType" class="bg-gray-900 border border-gray-800 rounded-lg px-2 py-1 text-[10px] text-gray-300 focus:outline-none">
                        <option value="all">All</option><option value="contact">Contact</option><option value="admin">You</option><option value="agent">AI</option>
                    </select>
                    <label class="flex items-center gap-1 text-[10px] text-gray-500"><input type="checkbox" wire:model="filterHasReactions" class="rounded border-gray-600"> Reactions</label>
                    <label class="flex items-center gap-1 text-[10px] text-gray-500"><input type="checkbox" wire:model="filterHasErrors" class="rounded border-gray-600"> Errors</label>
                </div>
                <div class="flex items-center gap-1 bg-gray-900 border border-gray-800 rounded-lg px-3 py-1">
                    <svg class="w-3 h-3 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <input type="date" wire:model="dateFrom" class="bg-transparent text-[10px] text-gray-300 focus:outline-none w-24 font-mono">
                </div><span class="text-gray-600 text-[10px]">to</span>
                <div class="flex items-center gap-1 bg-gray-900 border border-gray-800 rounded-lg px-3 py-1">
                    <input type="date" wire:model="dateTo" class="bg-transparent text-[10px] text-gray-300 focus:outline-none w-24 font-mono">
                </div>
                @if($dateFrom || $dateTo || $messageSearch || $filterSenderType !== 'all')
                <button wire:click="$set('messageSearch','');$set('dateFrom','');$set('dateTo','');$set('filterSenderType','all');$set('filterHasReactions',false);$set('filterHasErrors',false)" class="text-[9px] text-red-400 hover:text-red-300 uppercase tracking-wider px-2">Clear</button>
                @endif
            </div>

            <!-- Typing Indicator -->
            @if($isTyping)
            <div class="px-6 py-1 text-[10px] text-gray-400 italic bg-[#0b0e14]/80"><span class="animate-pulse">●</span> Contact is typing...</div>
            @endif

            <!-- Audio Recording Indicator -->
            @if($isRecording)
            <div class="px-6 py-3 bg-red-900/20 border-b border-red-800/30 flex items-center gap-3">
                <span class="text-red-400 animate-pulse text-[10px] font-bold uppercase tracking-widest">● RECORDING</span>
                <button wire:click="stopRecording" class="px-3 py-1.5 bg-red-600 hover:bg-red-500 text-white text-[10px] rounded transition-all">Stop</button>
                <button wire:click="uploadAudioMessage" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white text-[10px] rounded transition-all">Send</button>
                <button wire:click="isRecording = false" class="text-xs text-gray-500 hover:text-gray-300">Cancel</button>
            </div>
            @endif

            <!-- Chat History -->
            <div class="flex items-center justify-between px-6 py-2 bg-[#0b0e14]/80 border-b border-gray-800/50 text-[10px]">
                <!-- ... existing chat history controls ... -->
            </div>
            <!-- Scroll to Bottom Button -->
            <div x-data="{ visible: false }"
                 x-on:scroll.window="visible = $el.scrollTop > 300"
                 @scrolltobottom.window="visible = true"
                 class="absolute bottom-20 right-4 z-30">
                <button x-show="visible"
                        x-on:click="$dispatch('scrollToBottom')"
                        class="p-2 bg-blue-600 hover:bg-blue-500 text-white rounded-full shadow-lg shadow-blue-600/30 transition-all">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </button>
            </div>
@if($loadingMoreMessages)
             <div class="flex justify-center py-4">
                 <div class="w-8 h-8 border-2 border-blue-500/30 border-t-blue-500 rounded-full animate-spin"></div>
             </div>
             @endif
<div style="display: flex;flex-direction: column;" class="flex-1 overflow-y-auto p-6 space-y-4 scroll-smooth" id="chat-container"
                  x-ref="chatContainer"
                  x-init="setTimeout(() => { $el.scrollTop = $el.scrollHeight; }, 100)"
                  @scrolltobottom.window="$el.scrollTop = $el.scrollHeight">
                @foreach($renderMessages as $msg)
                    <div class="flex {{ $msg->sender_type == 'contact' ? 'justify-start' : 'justify-end' }} group animate-in fade-in slide-in-from-bottom-2 duration-300" wire:key="msg-{{ $msg->id }}-{{ $loop->index }}">
                        <div class="flex flex-col {{ $msg->sender_type == 'contact' ? 'items-start' : 'items-end' }} w-[80%]">
                            @if($showBatchOps)
                            <div class="flex items-center gap-2 mb-1">
                                <input type="checkbox"
                                       wire:model="selectedMessages"
                                       value="{{ $msg->id }}"
                                       class="rounded border-gray-600 text-blue-600 focus:ring-blue-500">
                                <span class="text-[8px] text-gray-500">{{ $msg->id }}</span>
                            </div>
                            @endif
                            <div class="w-full rounded-xl p-2 {{ $msg->sender_type == 'contact' ? 'bg-gray-800 text-white rounded-tl-none border border-gray-700' : ($msg->sender_type == 'agent' ? 'bg-purple-900/30 border border-purple-500/30 text-purple-100 rounded-tr-none' : 'bg-blue-600/90 text-white rounded-tr-none shadow-lg shadow-blue-600/5') }} {{ $msg->is_edited ? 'border-dashed border-yellow-500/50' : '' }}">
                                @if($msg->sender_type != 'contact')
                                    <div class="flex items-center justify-between gap-4 mb-0.5">
                                        <span class="text-[8px] font-black uppercase tracking-widest {{ $msg->sender_type == 'agent' ? 'text-purple-400' : 'text-blue-200' }}">{{ $msg->sender_type == 'agent' ? 'Nexus AI' : 'You' }}</span>
                                        @if($msg->is_edited)<span class="text-[8px] text-yellow-400">(edited)</span>@endif
                                    </div>
                                @endif
                                @if($msg->parent_message_id)
                                    <div class="text-[8px] text-gray-500 italic mb-1 border-l border-gray-600 pl-2">↱ {{ \Illuminate\Support\Str::limit($msg->parent?->body ?? 'Deleted', 40) }}</div>
                                @endif
                                <p class="text-xs leading-tight whitespace-pre-wrap">{{ $msg->body }}</p>
                                @if($msg->attachment_url)
                                    <div class="mt-1.5 p-1.5 bg-black/20 rounded-lg flex items-center gap-2">
                                        @if(str_starts_with($msg->attachment_type, 'image'))
                                            <img src="{{ $msg->attachment_url }}" alt="{{ $msg->attachment_name }}" class="max-h-32 rounded">
                                        @elseif(str_starts_with($msg->attachment_type, 'audio'))
                                            <audio controls src="{{ $msg->attachment_url }}" class="max-w-full scale-75 origin-left"></audio>
                                        @else
                                            <a href="{{ $msg->attachment_url }}" target="_blank" class="text-blue-400 text-[10px] underline">{{ $msg->attachment_name ?? 'File' }}</a>
                                        @endif
                                    </div>
                                @endif
                                 @if($msg->sender_type == 'agent' && $msg->confidence_score)
                                     <div class="mt-1 flex items-center gap-1">
                                         <div class="w-10 h-1 bg-purple-900/30 rounded-full overflow-hidden"><div class="h-full bg-purple-400 rounded-full" style="width:{{ $msg->confidence_score }}%"></div></div>
                                         <span class="text-[7px] text-purple-300">{{ $msg->confidence_score }}%</span>
                                     </div>
                                 @endif
                                 @if(!empty($msg->reactionCounts))
                                     <div class="mt-1 flex flex-wrap gap-1">
                                         @foreach($msg->reactionCounts as $emoji => $count)
                                             @php $hasReacted = $msg->userReacted[$emoji] ?? false; @endphp
                                             <button wire:click="toggleReaction({{ $msg->id }}, '{{ $emoji }}')" class="inline-flex items-center gap-0.5 px-1 py-0 rounded-full text-[8px] transition-all {{ $hasReacted ? 'bg-blue-600/30 border border-blue-500/50 text-blue-300' : 'bg-gray-800/50 border border-gray-700 text-gray-300' }}"><span>{{ $emoji }}</span><span>{{ $count }}</span></button>
                                         @endforeach
                                     </div>
                                 @endif
                            </div>
                            <!-- Actions Under Bubble -->
                            <div class="flex gap-1 mt-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button wire:click="startQuote({{ $msg->id }}, '{{ addslashes(\Illuminate\Support\Str::limit($msg->body, 50)) }}')" class="p-1 bg-gray-800 hover:bg-blue-600 text-gray-500 hover:text-white rounded" title="Reply"><svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg></button>
                                <button wire:click="toggleStar({{ $msg->id }})" class="p-1 bg-gray-800 hover:bg-yellow-600 text-gray-500 hover:text-white rounded" title="Star text-[8px]">{{ $msg->is_starred ? '⭐' : '☆' }}</button>
                                <button wire:click="openEditModal({{ $msg->id }})" class="p-1 bg-gray-800 hover:bg-indigo-600 text-gray-500 hover:text-white rounded" title="Edit" @if($msg->remote_id || $msg->sender_type !== 'admin') style="opacity:0.3;pointer-events:none" @endif><svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>
                                <button wire:click="openForwardModal({{ $msg->id }})" class="p-1 bg-gray-800 hover:bg-green-600 text-gray-500 hover:text-white rounded" title="Forward"><svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg></button>
                                <span class="text-[7px] text-gray-600 self-center ml-1">{{ $msg->sent_at?->format('H:i') }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- AI Copilot Panel -->
            @if($engagementMode == 'copilot' && $suggestions)
            <div class="px-6 py-4 bg-[#161b22]/95 backdrop-blur-md border-t border-purple-500/30 shadow-[0_-10px_30px_rgba(168,85,247,0.1)]">
                <div class="flex items-center gap-2 mb-3"><span class="w-2 h-2 rounded-full bg-purple-500 animate-pulse shadow-[0_0_10px_rgba(168,85,247,0.8)]"></span><span class="text-xs font-black text-purple-400 uppercase tracking-widest">AI Context & Suggestions</span></div>
                <div class="grid grid-cols-3 gap-3">
                    @foreach($suggestions->suggestions as $sug)
                        <button wire:click="selectSuggestion('{{ addslashes($sug) }}')" class="text-left p-3 rounded-xl bg-purple-500/5 border border-purple-500/20 hover:bg-purple-500/10 hover:border-purple-500/40 transition-all group relative overflow-hidden h-full"><div class="absolute inset-0 bg-gradient-to-br from-purple-500/0 to-purple-500/5 opacity-0 group-hover:opacity-100 transition-opacity"></div><p class="text-xs text-gray-300 group-hover:text-purple-200 line-clamp-2 italic relative z-10">"{{ $sug }}"</p></button>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Attachments / Action Bar -->
            <div class="px-6 py-2 bg-[#0b0e14]/90 backdrop-blur border-b border-gray-800 flex flex-wrap gap-2 items-center @if($isScheduling) opacity-50 pointer-events-none @endif">
                @if(!$isScheduling)
                <div class="flex items-center gap-1">
                    <button wire:click="toggleEmojiPicker" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded transition-all" title="Emoji"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></button>
                    <button wire:click="showFileUpload = !showFileUpload" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded transition-all" title="Attach"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg></button>
                    <button wire:click="startRecording" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded transition-all" title="Voice"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 1a3 3 0 00-3 3v7a3 3 0 006 0V4a3 3 0 00-3-3z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 10v2a7 7 0 01-14 0v-2m10 5a5 5 0 00-10 0v1a5 5 0 0010 0v-1z"/></svg></button>
                    <button wire:click="showNotificationsSettings = !showNotificationsSettings" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded transition-all" title="Notifications"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg></button>
                    <button wire:click="showKeyboardShortcuts = !showKeyboardShortcuts" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded transition-all" title="Shortcuts"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg></button>
                </div>
                <div class="flex items-center gap-1 ml-auto">
                    <button wire:click="toggleDarkMode" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded transition-all" title="Theme"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg></button>
                    <button wire:click="toggleBatchMode" class="p-1.5 bg-gray-800 hover:bg-gray-700 text-gray-400 hover:text-white rounded transition-all" title="Batch"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg></button>
                    @if(count($selectedMessages) > 0)
                    <button wire:click="batchDelete" class="p-1.5 bg-red-600/20 hover:bg-red-600/40 text-red-400 rounded text-[9px] font-bold px-2">{{ count(array_filter($selectedMessages)) }} sel</button>
                    @endif
                </div>
                @endif
            </div>

            <!-- File Upload Panel -->
            @if($showFileUpload)
            <div class="px-6 py-3 bg-gray-900/80 border-b border-gray-700">
                <div class="flex items-center gap-3">
                    <form wire:submit.prevent="uploadAttachment" enctype="multipart/form-data" class="flex items-center gap-3">
                        <input type="file" wire:model="attachmentFile" class="text-xs text-gray-400 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:bg-blue-600/20 file:text-blue-300 hover:file:bg-blue-600/30">
                        <button type="submit" class="px-3 py-1 bg-blue-600 hover:bg-blue-500 text-[10px] text-white rounded">Upload</button>
                        <button type="button" wire:click="showFileUpload = false" class="text-xs text-gray-500 hover:text-gray-300">Cancel</button>
                    </form>
                    @if($attachmentFile)
                    <span class="text-[10px] text-blue-400 truncate max-w-[200px]">{{ $attachmentFile->getClientOriginalName() }}</span>
                    @endif
                </div>
            </div>
            @endif

            <!-- Emoji Picker -->
            @if($showEmojiPicker)
            <div class="px-6 py-2 bg-[#161b22] border-b border-gray-700">
                <div class="grid grid-cols-10 gap-1 max-h-32 overflow-y-auto">
                    @foreach(['😀','😃','😄','😁','😆','😅','🤣','😂','🙂','😊','😇','🥰','😍','🤩','😘','😗','👍','👎','👏','🙌','🤝','💪','👋','🤗','❤️','🧡','💛','💚','💙','💜','🖤','🤍','🔥','⭐','✨','⚡','💯','🎉','🎊','👑','😢','😭','😤','🤬','👿','💀','☠️','🤡'] as $emoji)
                        <button wire:click="insertEmoji('{{ $emoji }}')" class="text-xl p-0.5 hover:bg-gray-700/50 rounded transition-all">{{ $emoji }}</button>
                    @endforeach
                </div>
            </div>
            @endif

<!-- Forward/Batch Modal -->
            @if($showForwardModal)
            <div wire:click.outside="showForwardModal = false" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
                <div class="bg-[#161b22] border border-gray-700 rounded-2xl p-6 w-96 max-h-[80vh] overflow-y-auto shadow-2xl" wire:click>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-sm font-bold text-white uppercase tracking-wider">Forward Messages</h3>
                        <button wire:click="showForwardModal = false" class="text-gray-400 hover:text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <div class="mb-3">
                        <label class="text-[10px] text-gray-500 uppercase font-mono mb-1 block">Select Contact</label>
                        <select wire:model="forwardTargetConversationId" class="w-full bg-gray-900 border border-gray-800 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
                            <option value="">-- Select --</option>
                            @foreach($forwardContacts as $contact)
                            <option value="{{ $contact->conversations()->first()?->id ?? '' }}">{{ $contact->name ?: $contact->phone_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(!empty(array_filter($selectedMessages)))
                    <div class="mb-3 text-[10px] text-gray-400">Forwarding {{ count(array_filter($selectedMessages)) }} message(s)</div>
                    @endif
                    <div class="flex gap-2">
                        <button wire:click="forwardMessages" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white text-[10px] font-bold py-2 rounded transition-all">Forward</button>
                        <button wire:click="showForwardModal = false" class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-[10px] font-bold py-2 px-4 rounded transition-all">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

<!-- Edit Message Modal -->
             @if($showEditModal)
             <div wire:click.outside="showEditModal = false" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
                 <div class="bg-[#161b22] border border-gray-700 rounded-2xl p-6 w-96 shadow-2xl" wire:click>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-sm font-bold text-white uppercase tracking-wider">Edit Message</h3>
                        <button wire:click="showEditModal = false" class="text-gray-400 hover:text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <textarea wire:model="editingMessageBody" rows="4" class="w-full bg-gray-900 border border-gray-800 rounded-lg py-2 px-3 text-sm text-white focus:outline-none focus:border-blue-500 font-mono">{{ $editingMessageBody }}</textarea>
                    <div class="flex gap-2 mt-3">
                        <button wire:click="saveEdit" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white text-[10px] font-bold py-2 rounded transition-all">Save</button>
                        <button wire:click="showEditModal = false" class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-[10px] font-bold py-2 px-4 rounded transition-all">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

<!-- Notifications Settings Panel -->
             @if($showNotificationsSettings)
             <div class="px-6 py-3 bg-[#161b22] border-b border-gray-700">
                 <div class="flex items-center justify-between mb-2">
                     <span class="text-[10px] font-bold text-white uppercase">Notification Settings</span>
                     <button wire:click="showNotificationsSettings = false" class="text-gray-500 hover:text-white"><svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                 </div>
                 <div class="flex items-center justify-between py-1">
                     <span class="text-[10px] text-gray-400">Sound</span>
                     <button wire:click="toggleNotificationSound" class="px-2 py-0.5 rounded text-[9px] font-bold {{ $notificationSoundEnabled ? 'bg-green-600/20 text-green-400' : 'bg-gray-800 text-gray-500' }}">{{ $notificationSoundEnabled ? 'ON' : 'OFF' }}</button>
                 </div>
                 <div class="flex items-center justify-between py-1">
                     <span class="text-[10px] text-gray-400">Read Receipts</span>
                     <button wire:click="toggleReadReceipts" class="px-2 py-0.5 rounded text-[9px] font-bold {{ $readReceiptsEnabled ? 'bg-blue-600/20 text-blue-400' : 'bg-gray-800 text-gray-500' }}">{{ $readReceiptsEnabled ? 'ON' : 'OFF' }}</button>
                 </div>
                 <div class="flex items-center justify-between py-1">
                     <span class="text-[10px] text-gray-400">Notification Volume</span>
                     <input type="range" min="0" max="100" value="80" wire:model="notificationVolume" class="w-20 h-1 bg-gray-700 rounded-lg appearance-none cursor-pointer range-sm">
                 </div>
             </div>
             @endif

             <!-- Keyboard Shortcuts Reference -->
             @if($showKeyboardShortcuts)
             <div class="px-6 py-3 bg-[#161b22] border-b border-gray-700">
                 <div class="flex items-center justify-between mb-2">
                     <span class="text-[10px] font-bold text-white uppercase">Keyboard Shortcuts</span>
                     <button wire:click="showKeyboardShortcuts = false" class="text-gray-500 hover:text-white"><svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                 </div>
                 <div class="grid grid-cols-2 gap-1 text-[10px]">
                     <div class="flex justify-between"><span class="text-gray-500">New message</span><kbd class="bg-gray-800 px-1.5 py-0.5 rounded text-[9px] text-gray-300">N</kbd></div>
                     <div class="flex justify-between"><span class="text-gray-500">Search</span><kbd class="bg-gray-800 px-1.5 py-0.5 rounded text-[9px] text-gray-300">/</kbd></div>
                     <div class="flex justify-between"><span class="text-gray-500">Emoji</span><kbd class="bg-gray-800 px-1.5 py-0.5 rounded text-[9px] text-gray-300">E</kbd></div>
                     <div class="flex justify-between"><span class="text-gray-500">Schedule</span><kbd class="bg-gray-800 px-1.5 py-0.5 rounded text-[9px] text-gray-300">S</kbd></div>
                     <div class="flex justify-between"><span class="text-gray-500">Clear search</span><kbd class="bg-gray-800 px-1.5 py-0.5 rounded text-[9px] text-gray-300">Esc</kbd></div>
                     <div class="flex justify-between"><span class="text-gray-500">Theme</span><kbd class="bg-gray-800 px-1.5 py-0.5 rounded text-[9px] text-gray-300">T</kbd></div>
                 </div>
             </div>
             @endif

<!-- Scheduled Messages Panel (overlay) -->
              @if($showScheduledPanel)
              <div wire:click.outside="showScheduledPanel = false" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
                  <div class="bg-[#161b22] border border-gray-700 rounded-2xl p-6 w-96 max-h-[80vh] overflow-y-auto shadow-2xl" wire:click>
                     <div class="flex justify-between items-center mb-4">
                         <h3 class="text-sm font-bold text-white uppercase">Scheduled Messages</h3>
                         <button wire:click="showScheduledPanel = false">✕</button>
                     </div>
@if(empty($pendingMessages))
                     <p class="text-[10px] text-gray-500 text-center py-4">No scheduled messages</p>
                     @else
                     @foreach($pendingMessages as $sm)
                     <div class="bg-gray-800/50 border border-gray-700 rounded-lg p-3 mb-2">
                         <div class="flex justify-between items-start">
                             <div class="flex-1">
                                 <p class="text-xs text-white truncate">{{ \Illuminate\Support\Str::limit($sm->body, 50) }}</p>
                                 <p class="text-[9px] text-gray-500 mt-1">{{ $sm->conversation->contact->name ?? $sm->conversation->contact->phone_number }}</p>
                                 <p class="text-[9px] text-amber-400 mt-1">📅 {{ $sm->scheduled_at->format('M j, Y H:i') }}</p>
                             </div>
                             <div class="flex flex-col gap-1">
                                 <button wire:click="editScheduledMessage({{ $sm->id }})" class="p-1 bg-gray-700 hover:bg-gray-600 rounded text-[10px]">✏️</button>
                                 <button wire:click="cancelScheduledMessage({{ $sm->id }})" class="p-1 bg-red-900/30 hover:bg-red-800/30 rounded text-[10px]">🗑</button>
                             </div>
                         </div>
                     </div>
                     @endforeach
                     @endif
                     <!-- Edit Modal within panel -->
                     @if($editingScheduleId)
                     <div class="mt-4 p-3 bg-gray-900 rounded-lg">
                         <h4 class="text-[10px] text-white font-bold mb-2">Edit Scheduled Message</h4>
                         <textarea wire:model="editScheduleBody" rows="3" class="w-full bg-gray-800 border border-gray-700 rounded px-2 py-1 text-xs text-white focus:outline-none"></textarea>
                         <div class="grid grid-cols-2 gap-2 mt-2">
                             <input type="date" wire:model="editScheduleDate" class="bg-gray-800 border border-gray-700 rounded px-2 py-1 text-[10px] text-white">
                             <input type="time" wire:model="editScheduleTime" class="bg-gray-800 border border-gray-700 rounded px-2 py-1 text-[10px] text-white">
                         </div>
                         <div class="flex gap-2 mt-2">
                             <button wire:click="saveScheduledEdit" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white text-[10px] py-1 rounded">Save</button>
                             <button wire:click="editingScheduleId = null" class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-[10px] py-1 rounded px-3">Cancel</button>
                         </div>
                     </div>
                     @endif
                 </div>
             </div>
             @endif

<!-- Contact Control Panel Modal -->
             @if($showContactPanel)
             <div wire:click.outside="showContactPanel = false" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
                 <div class="bg-[#161b22] border border-gray-700 rounded-2xl p-6 w-[540px] max-h-[85vh] overflow-y-auto shadow-2xl" wire:click>
                     <div class="flex justify-between items-center mb-4">
                         <h3 class="text-sm font-bold text-white uppercase tracking-wider">⚙️ Manage Contact</h3>
                         <button wire:click="closeContactPanel" class="text-gray-400 hover:text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                     </div>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-sm font-bold text-white uppercase tracking-wider">⚙️ Manage Contact</h3>
                        <button wire:click="closeContactPanel" class="text-gray-400 hover:text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <div class="flex gap-1 mb-4 border-b border-gray-700 pb-2">
                        @foreach(['information' => '📋 Info', 'memories' => '🧠 Memories', 'rules' => '📐 Rules', 'notes' => '📝 Notes'] as $tabKey => $tabLabel)
                            <button wire:click="setContactPanelTab('{{ $tabKey }}')" class="px-3 py-1 rounded text-[10px] font-bold uppercase transition-all {{ $contactPanelTab === $tabKey ? 'bg-blue-600/20 text-blue-400 border border-blue-500/30' : 'text-gray-500 hover:text-gray-300 hover:bg-gray-800/50' }}">{{ $tabLabel }}</button>
                        @endforeach
                    </div>

                    <!-- Information Tab -->
                    @if($contactPanelTab === 'information')
                    <div class="space-y-3">
                        <div>
                            <label for="contact-name" class="text-[9px] text-gray-500 uppercase font-mono block mb-1">Name</label>
                            <input id="contact-name" wire:model="contactInfo.name" type="text" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label for="contact-phone" class="text-[9px] text-gray-500 uppercase font-mono block mb-1">Phone</label>
                            <input id="contact-phone" wire:model="contactInfo.phone_number" type="text" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-blue-500" readonly>
                        </div>
                        <div>
                            <label for="contact-secondary-phone" class="text-[9px] text-gray-500 uppercase font-mono block mb-1">Secondary Phone</label>
                            <input id="contact-secondary-phone" wire:model="contactInfo.secondary_phone" type="text" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label for="contact-email" class="text-[9px] text-gray-500 uppercase font-mono block mb-1">Email</label>
                            <input id="contact-email" wire:model="contactInfo.email" type="email" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label for="contact-engagement-mode" class="text-[9px] text-gray-500 uppercase font-mono block mb-1">Engagement Mode</label>
                            <select id="contact-engagement-mode" wire:model="contactInfo.engagement_mode" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none">
                                <option value="manual">Manual</option>
                                <option value="auto">Auto</option>
                                <option value="copilot">Copilot</option>
                                <option value="gatekeeper">Gatekeeper</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[9px] text-gray-500 uppercase font-mono block mb-1">Sensitivity Level</label>
                            <select wire:model="contactInfo.sensitivity_level" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>
                    @endif

                    <!-- Memories Tab -->
                    @if($contactPanelTab === 'memories')
                    <div class="space-y-2">
                        @foreach($contactMemories as $index => $memory)
                        <div class="bg-gray-800/50 border border-gray-700 rounded-lg p-2 flex items-start gap-2">
                            <input wire:model="contactMemories.{{ $index }}.text" type="text" class="flex-1 bg-transparent text-sm text-white focus:outline-none" placeholder="Describe a key fact about this contact...">
                            <button wire:click="removeContactMemory({{ $index }})" class="text-gray-500 hover:text-red-400 text-xs p-1">✕</button>
                        </div>
                        @endforeach
                        <div class="flex gap-2">
                            <button wire:click="addContactMemory" class="px-3 py-1.5 bg-blue-600/20 hover:bg-blue-600/40 text-blue-400 rounded text-[10px] font-bold transition-all">+ Add Memory</button>
                        </div>
                    </div>
                    @endif

                    <!-- Rules Tab -->
                    @if($contactPanelTab === 'rules')
                    <div class="space-y-2">
                        @foreach($contactRules as $index => $rule)
                        <div class="bg-gray-800/50 border border-gray-700 rounded-lg p-2 flex items-start gap-2">
                            <select wire:model="contactRules.{{ $index }}.priority" class="bg-gray-900 border border-gray-700 rounded px-1.5 py-0.5 text-[10px] text-gray-300 focus:outline-none">
                                <option value="high">High</option>
                                <option value="medium">Medium</option>
                                <option value="low">Low</option>
                            </select>
                            <input wire:model="contactRules.{{ $index }}.text" type="text" class="flex-1 bg-transparent text-sm text-white focus:outline-none" placeholder="Describe behavioral guidelines...">
                            <button wire:click="removeContactRule({{ $index }})" class="text-gray-500 hover:text-red-400 text-xs p-1">✕</button>
                        </div>
                        @endforeach
                        <div>
                            <button wire:click="addContactRule" class="px-3 py-1.5 bg-blue-600/20 hover:bg-blue-600/40 text-blue-400 rounded text-[10px] font-bold transition-all">+ Add Rule</button>
                        </div>
                    </div>
                    @endif

                    <!-- Notes Tab -->
                    @if($contactPanelTab === 'notes')
                    <div class="space-y-2">
                        @foreach($contactNotes as $index => $note)
                        <div class="bg-gray-800/50 border border-gray-700 rounded-lg p-2 flex items-start gap-2">
                            <textarea wire:model="contactNotes.{{ $index }}.text" rows="3" class="flex-1 bg-transparent text-sm text-white focus:outline-none" placeholder="Write a note about this contact..."></textarea>
                            <button wire:click="removeContactNote({{ $index }})" class="text-gray-500 hover:text-red-400 text-xs p-1 shrink-0">✕</button>
                        </div>
                        @endforeach
                        <div>
                            <button wire:click="addContactNote" class="px-3 py-1.5 bg-blue-600/20 hover:bg-blue-600/40 text-blue-400 rounded text-[10px] font-bold transition-all">+ Add Note</button>
                        </div>
                    </div>
                    @endif

                    <div class="flex gap-2 mt-4 pt-4 border-t border-gray-700">
                        <button wire:click="saveContactPanel" wire:loading.attr="disabled" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white text-[10px] font-bold py-2 rounded transition-all flex items-center justify-center gap-2">
                             <span wire:loading.remove wire:target="saveContactPanel">💾</span>
                             <span wire:loading wire:target="saveContactPanel" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                             Save Changes
                         </button>
                        <button wire:click="closeContactPanel" class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-[10px] font-bold py-2 px-4 rounded transition-all">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

<div x-data="{ loadingMessages: $wire.entangle('loadingMessages') }" x-show="loadingMessages" class="absolute inset-0 bg-[#0b0e14]/80 z-30 flex items-center justify-center backdrop-blur-sm">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-8 h-8 border-2 border-blue-500/30 border-t-blue-500 rounded-full animate-spin"></div>
                    <span class="text-xs text-gray-500 animate-pulse">Loading messages...</span>
                </div>
            </div>

            <!-- Chat Input -->
             <div class="p-4 bg-[#0b0e14] border-t border-gray-800">
                @if($replyingToPreview)
                <div class="mb-2 flex items-center justify-between bg-blue-900/20 border border-blue-800/30 rounded-lg px-3 py-1.5">
                    <span class="text-[10px] text-blue-300 italic">↱ {{ \Illuminate\Support\Str::limit($replyingToPreview, 40) }}</span>
                    <button wire:click="cancelQuote" class="text-blue-400 hover:text-white"><svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                </div>
                @endif

                @if($isScheduling)
                <div class="mb-3 p-3 bg-indigo-900/20 border border-indigo-800/30 rounded-xl">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-[10px] font-bold text-indigo-300 uppercase tracking-widest">Schedule Message</span>
                        <button wire:click="toggleSchedule" class="text-indigo-400 hover:text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div><label class="text-[9px] text-gray-500 uppercase font-mono">Date</label><input type="date" wire:model="scheduleDate" class="w-full bg-[#0d1117] border border-gray-800 rounded px-3 py-2 text-sm text-white focus:border-indigo-500 outline-none font-mono"></div>
                        <div><label class="text-[9px] text-gray-500 uppercase font-mono">Time</label><input type="time" wire:model="scheduleTime" class="w-full bg-[#0d1117] border border-gray-800 rounded px-3 py-2 text-sm text-white focus:border-indigo-500 outline-none font-mono"></div>
                    </div>
                    <button wire:click="scheduleMessage" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold uppercase tracking-widest py-2 rounded-lg transition-all">Confirm Schedule</button>
                </div>
                @endif

<form wire:submit.prevent="sendMessage" class="flex gap-4">
                     <label for="main-chat-input" class="sr-only">Type your message</label>
                    <textarea id="main-chat-input" rows="1" wire:model="messageBody" placeholder="{{ $isScheduling ? 'Schedule first' : ($replyingToPreview ? 'Reply...' : 'Type a message...') }}" class="flex-1 bg-gray-900 border border-gray-800 rounded-xl py-3 px-6 text-white focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/20 transition-all shadow-inner resize-none overflow-hidden {{ $isScheduling ? 'opacity-50' : '' }}" oninput="this.style.height='';this.style.height=this.scrollHeight+'px'" {{ $isScheduling ? 'disabled' : '' }} aria-label="Type your message"></textarea>
                    <div class="flex flex-col gap-2">
                        <button type="button" wire:click="toggleSchedule" class="px-3 py-2 bg-indigo-600/20 border border-indigo-500/30 text-indigo-300 hover:bg-indigo-600/30 rounded transition-all self-end" title="Schedule"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white px-4 rounded-xl font-bold transition-all shadow-lg shadow-blue-600/20 flex items-center justify-center h-fit self-end py-2" wire:loading.attr="disabled" wire:target="sendMessage"><svg class="h-4 w-4 transform group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg></button>
                    </div>
                </form>
            </div>
        @else
            <div class="flex-1 flex flex-col items-center justify-center text-center p-12">
                <div class="w-24 h-24 rounded-3xl bg-gray-800/30 flex items-center justify-center mb-6 border border-gray-700/50 shadow-2xl relative overflow-hidden">
                    <div class="absolute inset-0 bg-gradient-to-br from-blue-500/10 to-purple-500/10 animate-pulse"></div>
                    <svg class="h-12 w-12 text-gray-500 relative z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                </div>
                <h2 class="text-3xl font-black text-white mb-2 tracking-tighter uppercase">Nexus <span class="text-blue-500 text-shadow-blue">Web</span></h2>
                <p class="text-gray-500 max-w-sm text-sm">Select a conversation to start chatting.</p>
                <div class="mt-8 flex gap-4">
                    <div class="flex items-center gap-2 text-[10px] font-bold text-gray-600 uppercase tracking-widest border border-gray-800 px-3 py-1 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-blue-500 shadow-[0_0_5px_#3b82f6]"></span>Sync</div>
                    <div class="flex items-center gap-2 text-[10px] font-bold text-gray-600 uppercase tracking-widest border border-gray-800 px-3 py-1 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-purple-500 shadow-[0_0_5px_#a855f7]"></span>AI</div>
                </div>
            </div>
        @endif
    </div>

    <style>
        ::-webkit-scrollbar{width:6px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:#1f2937;border-radius:10px}
        ::-webkit-scrollbar-thumb:hover{background:#374151}
        .text-shadow-blue{text-shadow:0 0 10px rgba(59,130,246,.5)}
        kbd{font-family:inherit}
    </style>

    <script>
        // Auto-dismiss initial loader (no Alpine.js dependency)
        (function() {
            var loader = document.getElementById('nexus-initial-loader');
            if (loader) {
                var safetyTimer = setTimeout(function() {
                    loader.style.opacity = '0';
                    setTimeout(function() { if (loader.parentNode) loader.parentNode.removeChild(loader); }, 300);
                }, 2000);
                document.addEventListener('livewire:initialized', function() {
                    clearTimeout(safetyTimer);
                    loader.style.opacity = '0';
                    setTimeout(function() { if (loader.parentNode) loader.parentNode.removeChild(loader); }, 300);
                });
            }
        })();

        function scrollToBottom(){
            const e = document.getElementById('chat-container');
            if(e) {
                e.scrollTo({ top: e.scrollHeight, behavior: 'smooth' });
            }
        }
        document.addEventListener('livewire:initialized', () => {
            setTimeout(scrollToBottom, 100);
            Livewire.on('chatUpdated', () => {
                setTimeout(scrollToBottom, 100);
            });
            Livewire.on('scrollToBottom', () => {
                setTimeout(scrollToBottom, 100);
            });
        });
        document.addEventListener('livewire:navigated', () => setTimeout(scrollToBottom, 100));

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
                if (e.key === 'Escape') e.target.blur();
                // Enter to send message (unless shift is pressed for newline)
                if (e.key === 'Enter' && !e.shiftKey && e.target.getAttribute('wire:model') === 'messageBody') {
                    e.preventDefault();
                    @this.sendMessage();
                }
                return;
            }
            switch(e.key.toLowerCase()) {
                case 'n': e.preventDefault(); break; // focus input handled by Livewire
                case '/': e.preventDefault(); document.querySelector('input[wire\\:model\\.live=\"messageSearch\"]')?.focus(); break;
                case 't': @this.toggleDarkMode(); break;
            }
        });
    </script>
</div>
