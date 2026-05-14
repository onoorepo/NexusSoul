<div class="flex h-[85vh] gap-6">
    <!-- Left Side: Chat History (60%) -->
    <div class="flex-1 nexus-border bg-[#161b22] rounded-xl flex flex-col overflow-hidden">
        <div class="p-4 border-b border-gray-800 bg-[#0d1117] flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center font-bold">
                    {{ substr($conversation->contact->name ?? 'U', 0, 1) }}
                </div>
                <div>
                    <h3 class="font-bold text-white">{{ $conversation->contact->name ?? 'Unknown' }}</h3>
                    <p class="text-xs text-green-500">{{ $conversation->contact->phone_number }}</p>
                </div>
            </div>
            <span class="text-xs px-2 py-1 rounded bg-blue-900/30 text-blue-400 border border-blue-800 uppercase font-bold">
                Mode: {{ $conversation->current_mode }}
            </span>
        </div>

        <!-- Messages Area -->
        <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-[#0d1117]/50" wire:poll.3s>
            @foreach($conversation->messages as $msg)
                <div class="flex {{ $msg->sender_type == 'contact' ? 'justify-start' : 'justify-end' }}">
                    <div class="max-w-[70%] p-3 rounded-2xl text-sm {{ $msg->sender_type == 'contact' ? 'bg-gray-800 text-gray-200 rounded-tl-none' : 'nexus-gradient text-white rounded-tr-none' }}">
                        <p>{{ $msg->body }}</p>
                        <span class="text-[10px] opacity-50 block mt-1">{{ $msg->created_at->format('H:i') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Input Area -->
        <div class="p-4 bg-[#161b22] border-t border-gray-800">
            <form wire:submit.prevent="sendMessage" class="flex gap-2">
                <input type="text" wire:model="newMessage" placeholder="Type your message here..." class="flex-1 bg-[#0d1117] border border-gray-700 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-blue-500">
                <button type="submit" class="nexus-gradient px-6 py-2 rounded-lg font-bold text-sm">SEND</button>
            </form>
        </div>
    </div>

    <!-- Right Side: AI Intelligence (40%) -->
    <div class="w-[400px] flex flex-col gap-4">
        <!-- Sentiment & Analysis -->
        <div class="nexus-border bg-[#161b22] p-4 rounded-xl">
            <h4 class="text-xs font-bold text-blue-500 uppercase tracking-widest mb-3">AI Context Analysis</h4>
            <div class="bg-blue-900/10 border border-blue-900/30 p-3 rounded-lg text-sm italic text-blue-200">
                "{{ $suggestion->analysis ?? 'Waiting for next message to analyze...' }}"
            </div>
        </div>

        <!-- Smart Suggestions -->
        <div class="nexus-border bg-[#161b22] p-4 rounded-xl flex-1 overflow-y-auto">
            <h4 class="text-xs font-bold text-purple-500 uppercase tracking-widest mb-3">Suggested Replies (Copilot)</h4>
            <div class="space-y-3">
                @if($suggestion && is_array($suggestion->suggestions))
                    @foreach($suggestion->suggestions as $sug)
                        <button
                            wire:click="sendSuggestion('{{ addslashes($sug) }}')"
                            class="w-full text-left p-3 rounded-lg bg-[#0d1117] border border-gray-800 hover:border-purple-500 transition group">
                            <p class="text-sm text-gray-300 group-hover:text-white">{{ $sug }}</p>
                            <span class="text-[10px] text-purple-500 font-bold mt-2 block opacity-0 group-hover:opacity-100 transition">CLICK TO SEND →</span>
                        </button>
                    @endforeach
                @else
                    <p class="text-xs text-gray-600 italic">No suggestions generated yet.</p>
                @endif
            </div>
        </div>
    </div>
</div>
