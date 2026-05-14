<div wire:init="loadInitialData" class="flex h-[calc(100vh-64px)] bg-[#0b0e14] text-gray-300 font-sans overflow-hidden relative">
    <!-- Initial Full-Page Loader -->
    @if(!$isLoaded)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-[#0b0e14]/90 backdrop-blur-md">
            <div class="bg-[#161b22] border border-gray-800 p-8 rounded-3xl shadow-2xl flex flex-col items-center gap-6 relative overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-r from-blue-500/10 to-purple-500/10 animate-pulse"></div>
                <div class="relative w-16 h-16 flex items-center justify-center">
                    <div class="absolute inset-0 border-4 border-blue-500/20 border-t-blue-500 rounded-full animate-spin"></div>
                    <div class="absolute inset-2 border-4 border-purple-500/20 border-b-purple-500 rounded-full animate-[spin_1.5s_linear_infinite_reverse]"></div>
                </div>
                <div class="text-center relative z-10">
                    <h3 class="text-white font-black text-lg tracking-widest uppercase mb-1 flex items-center justify-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                        Nexus Live
                    </h3>
                    <p class="text-xs font-bold text-blue-500 uppercase animate-pulse">{{ $loadingLog }}</p>
                </div>
            </div>
        </div>
    @endif
    
    <!-- Loader for chat switching -->
    <div wire:loading wire:target="loadChat" class="absolute inset-0 z-[60] flex items-center justify-center bg-[#0b0e14]/50 backdrop-blur-sm">
        <div class="bg-gray-900 border border-gray-800 p-4 rounded-xl shadow-2xl flex items-center gap-3">
            <div class="w-6 h-6 border-2 border-blue-500/20 border-t-blue-500 rounded-full animate-spin"></div>
            <p class="text-[10px] font-black tracking-widest text-blue-500 uppercase">Loading Chat...</p>
        </div>
    </div>
    
    <!-- Left Sidebar: Live WAHA Chats -->
    <div class="{{ $showSidebar ? 'flex' : 'hidden' }} md:flex w-full md:w-1/3 border-r border-gray-800 flex-col bg-[#0f121a] absolute md:relative inset-0 z-20">
        <div class="p-4 border-b border-gray-800 bg-[#0b0e14]">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-black text-white tracking-widest uppercase flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-green-500 animate-pulse"></span>
                    Nexus Live
                </h2>
                <div class="text-[10px] bg-green-500/10 text-green-500 px-2 py-1 rounded border border-green-500/20 font-bold uppercase">Live Session</div>
            </div>
            <div class="relative">
                <input type="text" wire:model.live="search" placeholder="Search live chats..." class="w-full bg-gray-900 border border-gray-800 rounded-xl py-2.5 px-4 text-sm focus:outline-none focus:border-blue-500 transition-all shadow-inner">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 absolute right-4 top-3 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
        </div>
        
         <div class="flex-1 overflow-y-auto custom-scrollbar relative">
             @if($isLoaded && empty($chats))
                 <div class="p-8 text-center text-gray-600">
                     <p class="text-sm">No active chats found on WAHA server.</p>
                     <button wire:click="loadInitialData" class="mt-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded">
                         Retry Connection
                     </button>
                 </div>
             @endif
             @foreach($chats as $chat)
                <div 
                    wire:click="loadChat('{{ $chat['id'] }}')"
                    class="flex items-center gap-4 p-4 cursor-pointer hover:bg-gray-800/40 transition-all border-b border-gray-800/20 {{ $activeChatId == $chat['id'] ? 'bg-blue-600/10 border-l-4 border-l-blue-500 shadow-[inset_10px_0_20px_rgba(59,130,246,0.05)]' : '' }}"
                >
                    <div class="relative flex-shrink-0">
                        @if($chat['picture'] ?? null)
                            <img src="{{ $chat['picture'] }}" class="w-12 h-12 rounded-full border border-gray-700 shadow-lg">
                        @else
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-600/20 to-purple-600/20 flex items-center justify-center border border-gray-700/50 text-blue-400 font-bold shadow-lg">
                                {{ mb_substr($chat['name'] ?? $chat['id'], 0, 1) }}
                            </div>
                        @endif
                    </div>
                    
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-baseline">
                            <h3 class="font-bold text-sm text-white truncate">{{ $chat['name'] ?: $chat['id'] }}</h3>
                            @if(isset($chat['lastMessage']['timestamp']))
                                <span class="text-[10px] text-gray-600 font-medium">{{ date('H:i', $chat['lastMessage']['timestamp']) }}</span>
                            @endif
                        </div>
                        <div class="flex justify-between items-center mt-0.5">
                            <p class="text-xs text-gray-500 truncate w-full italic">
                                {{ $chat['lastMessage']['body'] ?? 'No messages' }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Right Main Area: Live Chat Window -->
    <div class="{{ !$showSidebar ? 'flex' : 'hidden' }} md:flex flex-1 flex flex-col relative bg-[#0b0e14] bg-[url('https://www.transparenttextures.com/patterns/asfalt-dark.png')]">
        @if($activeChat)
            <!-- Chat Header -->
            <div class="p-4 border-b border-gray-800 bg-[#0b0e14]/95 backdrop-blur-xl flex items-center justify-between z-10 shadow-xl">
                <div class="flex items-center gap-4">
                    <button wire:click="$set('showSidebar', true)" class="md:hidden text-gray-400 hover:text-white p-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                    </button>
                    <div class="relative">
                        @if($activeChat['picture'] ?? null)
                            <img src="{{ $activeChat['picture'] }}" class="w-10 h-10 rounded-full border border-blue-500/30">
                        @else
                            <div class="w-10 h-10 rounded-full bg-blue-600/20 flex items-center justify-center text-blue-400 font-bold border border-blue-500/30">
                                {{ mb_substr($activeChat['name'] ?? $activeChat['id'], 0, 1) }}
                            </div>
                        @endif
                        <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-green-500 border-2 border-[#0b0e14] rounded-full"></span>
                    </div>
                    <div>
                        <h3 class="font-bold text-white text-base tracking-tight">{{ $activeChat['name'] ?: $activeChat['id'] }}</h3>
                        <p class="text-[10px] text-blue-500 font-black uppercase tracking-widest">LIVE SESSION</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-4">
                    <button class="text-gray-500 hover:text-white transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </button>
                </div>
            </div>

            <!-- Chat History -->
            <div class="flex-1 overflow-y-auto p-4 md:p-6 space-y-4 custom-scrollbar" id="live-chat-container">
                <div class="flex justify-center mb-4">
                    <span class="px-3 py-1 rounded-full bg-gray-800/50 text-[10px] text-gray-500 font-bold uppercase tracking-widest border border-gray-700/30">WAHA End-to-End Encryption</span>
                </div>

                @foreach($messages as $msg)
                    <div class="flex {{ $msg['fromMe'] ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[85%] md:max-w-[70%] rounded-2xl p-3.5 {{ $msg['fromMe'] ? 'bg-blue-600 text-white rounded-tr-none shadow-lg shadow-blue-600/10 border border-blue-500/20' : 'bg-gray-800/80 backdrop-blur-sm text-gray-200 rounded-tl-none border border-gray-700/50' }}">
                            
                            <!-- Image Preview -->
                            @if(isset($msg['hasMedia']) && $msg['hasMedia'])
                                <div class="mb-2 rounded-lg overflow-hidden bg-black/20 group relative">
                                    <img 
                                        src="{{ $msg['mediaUrl'] ?? '' }}" 
                                        class="w-full max-h-80 object-cover cursor-pointer hover:scale-105 transition-transform duration-500"
                                        onerror="this.src='https://via.placeholder.com/400x300?text=Media+Loading...'"
                                        onclick="window.open(this.src)"
                                    >
                                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                    </div>
                                </div>
                            @endif

                            <p class="text-sm leading-relaxed whitespace-pre-wrap">{{ $msg['body'] ?? '' }}</p>

                            @if(isset($msg['reasoning']) && $msg['reasoning'])
                                <div class="mt-2 pt-1.5 border-t border-white/10">
                                    <button wire:click="$set('selectedReasoning', '{{ addslashes($msg['reasoning']) }}')" class="flex items-center gap-1 text-[9px] font-black uppercase tracking-widest text-blue-200 hover:text-white transition-colors">
                                        <svg class="w-3 h-3 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                        Neural Trace
                                    </button>
                                </div>
                            @endif

                            
                            <div class="mt-1 flex items-center justify-end gap-1 opacity-50">
                                <span class="text-[9px] font-medium">{{ date('H:i', $msg['timestamp']) }}</span>
                                @if($msg['fromMe'])
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Chat Input -->
            <div class="p-4 bg-[#0b0e14]/95 backdrop-blur-xl border-t border-gray-800 shadow-[0_-10px_30px_rgba(0,0,0,0.3)] relative">
                
                <!-- Emoji Picker -->
                @if($showEmojiPicker)
                    <div class="absolute bottom-full left-4 mb-4 p-4 bg-gray-900 border border-gray-800 rounded-2xl shadow-2xl z-50 grid grid-cols-5 md:grid-cols-10 gap-3 animate-in fade-in slide-in-from-bottom-4">
                        @foreach($emojis as $emoji)
                            <button 
                                wire:click="addEmoji('{{ $emoji }}')" 
                                class="text-2xl hover:scale-125 transition-transform active:scale-95"
                            >
                                {{ $emoji }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <form wire:submit.prevent="sendMessage" class="flex items-center gap-2 md:gap-3">
                    <div class="flex items-center gap-1 md:gap-2">
                        <!-- Emoji Toggle -->
                        <button 
                            type="button" 
                            wire:click="toggleEmojiPicker"
                            class="p-2 text-gray-500 hover:text-yellow-500 transition-colors {{ $showEmojiPicker ? 'text-yellow-500' : '' }}"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </button>

                        <!-- Image Upload -->
                        <label class="p-2 text-gray-500 hover:text-blue-500 transition-colors cursor-pointer relative group">
                            <input type="file" wire:model="image" class="hidden" accept="image/*">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <div wire:loading wire:target="image" class="absolute inset-0 bg-blue-500/20 rounded-full animate-pulse"></div>
                        </label>

                        <!-- File Upload -->
                        <label class="p-2 text-gray-500 hover:text-purple-500 transition-colors cursor-pointer relative group">
                            <input type="file" wire:model="file" class="hidden">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.414a4 4 0 00-5.656-5.656l-6.415 6.414a6 6 0 108.486 8.486L20.5 13" /></svg>
                            <div wire:loading wire:target="file" class="absolute inset-0 bg-purple-500/20 rounded-full animate-pulse"></div>
                        </label>
                    </div>

                    <input 
                        type="text" 
                        wire:model="messageBody"
                        placeholder="Type a message..." 
                        class="flex-1 bg-gray-900/50 border border-gray-800 rounded-xl py-3 px-4 md:px-6 text-white focus:outline-none focus:border-blue-600 focus:ring-1 focus:ring-blue-600/20 transition-all shadow-inner placeholder-gray-600"
                    >
                    
                    <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white p-3 md:px-8 rounded-xl font-black transition-all shadow-lg shadow-blue-600/30 flex items-center justify-center gap-2 group active:scale-95 relative overflow-hidden">
                        <span class="hidden md:inline relative z-10">SEND</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-4 md:w-4 transform group-hover:translate-x-1 transition-transform relative z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                        <div wire:loading wire:target="sendMessage" class="absolute inset-0 bg-blue-700 z-20 flex items-center justify-center">
                            <div class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
                        </div>
                    </button>
                </form>
            </div>
        @else
            <div class="flex-1 flex flex-col items-center justify-center text-center p-12">
                <div class="relative">
                    <div class="absolute inset-0 bg-blue-500 rounded-full blur-3xl opacity-10 animate-pulse"></div>
                    <div class="w-32 h-32 rounded-full bg-gray-900 border border-gray-800 flex items-center justify-center mb-8 relative z-10 shadow-2xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
                        </svg>
                    </div>
                </div>
                <h2 class="text-4xl font-black text-white mb-4 tracking-tighter uppercase italic">Nexus <span class="text-blue-500 shadow-blue">Live</span></h2>
                <p class="text-gray-500 max-w-sm text-sm leading-relaxed">Select a chat to start a live session.</p>
            </div>
        @endif
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #1f2937; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #3b82f6; }
        .shadow-blue { text-shadow: 0 0 20px rgba(59, 130, 246, 0.4); }
        
        @keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slide-in-from-bottom { from { transform: translateY(1rem); } to { transform: translateY(0); } }
        .animate-in { animation: fade-in 0.2s ease-out, slide-in-from-bottom 0.2s ease-out; }
    </style>

    <script>
        function scrollToBottom() {
            const container = document.getElementById('live-chat-container');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }
        
        document.addEventListener('livewire:initialized', () => {
            scrollToBottom();
            
            Livewire.on('chatLoaded', () => {
                setTimeout(scrollToBottom, 100);
            });
        });
        
        document.addEventListener('livewire:navigated', scrollToBottom);
        
        // Use MutationObserver as a fallback to catch DOM changes
        const observer = new MutationObserver(scrollToBottom);
        const chatContainer = document.getElementById('live-chat-container');
        if(chatContainer) {
            observer.observe(chatContainer, { childList: true, subtree: true });
        }
    </script>
    <!-- Reasoning Side-Panel (Slide-over) -->
    @if($selectedReasoning)
        <div class="fixed inset-0 z-[100] flex justify-end">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" wire:click="$set('selectedReasoning', null)"></div>
            <div class="relative w-full max-w-md bg-[#161b22] h-full shadow-2xl border-l border-blue-500/30 flex flex-col animate-slide-in-right">
                <div class="p-6 border-b border-gray-800 flex justify-between items-center bg-gray-900/50">
                    <h3 class="text-lg font-black text-white italic uppercase tracking-tighter flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        Neural Execution Trace
                    </h3>
                    <button wire:click="$set('selectedReasoning', null)" class="text-gray-500 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-6 font-mono text-[11px] leading-relaxed space-y-4 custom-scrollbar">
                    @foreach(explode("\n", $selectedReasoning) as $line)
                        <div class="flex gap-3 py-2 border-b border-gray-800/30">
                            <span class="text-blue-500/50 select-none">></span>
                            <span class="text-gray-300">{{ $line }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="p-6 bg-blue-500/5 border-t border-blue-500/20">
                    <p class="text-[9px] text-gray-500 uppercase font-black tracking-widest">End of Logic Audit</p>
                </div>
            </div>
        </div>
    @endif

    <style>
        .animate-slide-in-right { animation: slideInRight 0.3s ease-out; }
        @keyframes slideInRight {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #000; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #1f6feb; border-radius: 10px; }
    </style>
</div>

