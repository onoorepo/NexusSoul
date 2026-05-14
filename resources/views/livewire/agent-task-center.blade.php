<div class="space-y-8" wire:poll.3s>
    <!-- Task Creation Form -->
    <div class="relative group">
        <div class="absolute -inset-0.5 bg-gradient-to-r from-blue-500 to-cyan-600 rounded-xl blur opacity-20 group-hover:opacity-40 transition duration-1000"></div>
        <div class="relative nexus-border bg-[#161b22] p-6 rounded-xl overflow-hidden">
            <div class="absolute top-0 right-0 p-4">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 bg-blue-500 rounded-full animate-ping"></span>
                    <span class="text-[10px] font-mono text-blue-400 uppercase tracking-widest">Uplink Active</span>
                </div>
            </div>

            <h2 class="text-2xl font-black text-white mb-6 flex items-center gap-3 italic uppercase tracking-tighter">
                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                Issue Neural Mission
            </h2>

            @if (session()->has('message'))
                <div class="mb-6 p-3 bg-blue-500/10 border border-blue-500/50 rounded text-blue-400 text-xs font-mono animate-pulse">
                    > {{ session('message') }}
                </div>
            @endif

            <form wire:submit.prevent="createTask" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div>
                        <label for="mission-identifier" class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5 ml-1">Mission Identifier</label>
                        <input type="text" id="mission-identifier" wire:model="title" placeholder="COMMAND_ID_01..."
                            aria-required="true" @error('title') aria-invalid="true" @enderror
                            class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-blue-100 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-all placeholder:text-gray-700 font-mono">
                        @error('title') <span id="title-error" class="text-red-500 text-[10px] font-mono">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="objective-parameters" class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5 ml-1">Objective Parameters</label>
                        <textarea id="objective-parameters" wire:model="description" rows="4" placeholder="DEFINE_OBJECTIVES..."
                            aria-required="true" @error('description') aria-invalid="true" @enderror
                            class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-gray-300 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-all placeholder:text-gray-700 font-mono"></textarea>
                        @error('description') <span id="description-error" class="text-red-500 text-[10px] font-mono">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex flex-col justify-end pb-1">
                    <div class="bg-blue-500/5 border border-blue-500/10 rounded-lg p-4 mb-4">
                        <p class="text-[10px] text-gray-500 font-mono leading-relaxed">
                            <span class="text-blue-500 font-bold">WARNING:</span> Autonomous agents will utilize available LLM tokens and external tools to complete missions. Monitor logs for real-time progress.
                        </p>
                    </div>
                    <button type="submit" class="relative overflow-hidden group/btn nexus-gradient px-8 py-4 rounded-lg font-black text-sm text-white transition-all hover:scale-[1.02] active:scale-[0.98]">
                        <span class="relative z-10 flex items-center justify-center gap-2">
                            INITIALIZE AGENT SEQUENCE
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </span>
                        <div class="absolute inset-0 bg-white/20 translate-x-[-100%] group-hover/btn:translate-x-[100%] transition-transform duration-500"></div>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Active Missions List -->
    <div class="space-y-6">
        <div class="flex items-center justify-between border-b border-gray-800 pb-4">
            <h2 class="text-xl font-bold text-gray-300 italic uppercase tracking-tighter flex items-center gap-2">
                <span class="w-2 h-6 bg-blue-500 rounded-full"></span>
                Mission Command Center
            </h2>
            <div class="flex gap-4">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 bg-yellow-500 rounded-full"></span>
                    <span class="text-[10px] text-gray-500 font-mono uppercase">Processing</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                    <span class="text-[10px] text-gray-500 font-mono uppercase">Success</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6">
            @forelse($tasks as $task)
            <div class="relative nexus-border bg-[#161b22] rounded-xl overflow-hidden transition-all duration-500 hover:border-gray-600">
                <div class="p-5 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-gray-800/20">
                    <div class="flex items-center gap-4">
                        <div @class([
                            'w-12 h-12 rounded flex items-center justify-center border',
                            'bg-blue-500/10 border-blue-500/50 text-blue-500' => $task->status == 'pending' && !$task->is_paused,
                            'bg-yellow-500/10 border-yellow-500/50 text-yellow-500 animate-pulse' => $task->status == 'processing',
                            'bg-green-500/10 border-green-500/50 text-green-500' => $task->status == 'completed',
                            'bg-red-500/10 border-red-500/50 text-red-500' => $task->status == 'failed',
                            'bg-orange-500/10 border-orange-500/50 text-orange-500' => $task->is_paused,
                        ])>
                            @if($task->is_paused)
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            @elseif($task->status == 'completed')
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            @elseif($task->status == 'failed')
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            @else
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            @endif
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-bold text-white tracking-tight">{{ $task->title }}</h3>
                                @if($task->is_paused)
                                    <span class="text-[9px] bg-orange-500/20 text-orange-400 px-1.5 rounded border border-orange-500/30 uppercase font-black tracking-tighter">Paused</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 font-mono mt-0.5">AUTH_ID: {{ strtoupper(substr(md5($task->id), 0, 8)) }} | {{ $task->created_at->format('H:i:s') }} UTC | Step {{ $task->current_step }}</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        @if($task->status == 'processing' && !$task->is_paused)
                            <button wire:click="pauseTask({{ $task->id }})" class="p-2 bg-yellow-500/10 hover:bg-yellow-500/20 border border-yellow-500/30 rounded text-yellow-500 transition-all shadow-sm" title="Pause Mission">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </button>
                        @elseif($task->is_paused || ($task->status == 'failed' && $task->current_step > 0))
                            <button wire:click="resumeTask({{ $task->id }})" class="p-2 bg-green-500/10 hover:bg-green-500/20 border border-green-500/30 rounded text-green-500 transition-all shadow-sm" title="Resume Mission">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </button>
                        @endif

                        @if(in_array($task->status, ['pending', 'processing']))
                            <button wire:click="cancelTask({{ $task->id }})" class="p-2 bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 rounded text-red-500 transition-all shadow-sm" title="Abort Mission">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                            </button>
                        @else
                            <button wire:click="deleteTask({{ $task->id }})" class="p-2 bg-gray-500/10 hover:bg-red-500/20 border border-gray-800 rounded text-gray-500 hover:text-red-400 transition-all shadow-sm" title="Purge Data">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-px bg-gray-800/30 border-t border-gray-800">
                    <!-- Terminal Log View -->
                    <div class="bg-black/40 p-4 font-mono text-[10px] leading-relaxed max-h-64 overflow-y-auto custom-scrollbar border-r border-gray-800">
                        <div class="flex items-center gap-2 mb-3 text-blue-500/70 border-b border-gray-900 pb-2">
                            <span class="uppercase tracking-widest font-black">Neural Execution Log</span>
                        </div>
                        
                        <div class="space-y-1">
                            @foreach($task->execution_logs ?? [] as $log)
                                <div class="flex gap-2">
                                    <span class="text-gray-700 select-none">></span>
                                    <span class="text-gray-400">{{ $log }}</span>
                                </div>
                            @endforeach
                            @if($task->status == 'processing' && !$task->is_paused)
                                <div class="flex gap-2 items-center text-blue-400 mt-2">
                                    <span class="animate-pulse">></span>
                                    <span class="animate-pulse italic">Thinking...</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Mission Registry View -->
                    <div class="bg-black/60 p-4 font-mono text-[10px] leading-relaxed max-h-64 overflow-y-auto custom-scrollbar">
                        <div class="flex items-center gap-2 mb-3 text-green-500/70 border-b border-gray-900 pb-2">
                            <span class="uppercase tracking-widest font-black">Mission Registry</span>
                        </div>
                        
                        <div class="space-y-2">
                            @php $registries = \App\Models\MissionRegistry::where('task_id', $task->id)->latest()->get(); @endphp
                            @foreach($registries as $reg)
                                <div class="flex flex-col border-l border-gray-800 pl-3 py-1">
                                    <div class="flex items-center gap-2">
                                        <span @class([
                                            'text-[8px] px-1 rounded font-black',
                                            'bg-blue-500/20 text-blue-400' => $reg->event_type == 'INFO',
                                            'bg-red-500/20 text-red-400' => $reg->event_type == 'ERROR',
                                            'bg-green-500/20 text-green-400' => $reg->event_type == 'SYSTEM',
                                            'bg-purple-500/20 text-purple-400' => $reg->event_type == 'ADMIN',
                                        ])>{{ $reg->event_type }}</span>
                                        <span class="text-gray-600 text-[8px]">{{ $reg->created_at->format('H:i:s') }}</span>
                                    </div>
                                    <div class="text-gray-300 mt-1">{{ $reg->message }}</div>
                                </div>
                            @endforeach
                            @if($registries->isEmpty())
                                <div class="text-gray-700 italic">No registry events recorded yet.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="nexus-border bg-[#161b22] p-12 rounded-xl text-center">
                <div class="w-16 h-16 bg-gray-800/50 rounded-full flex items-center justify-center mx-auto mb-4 border border-gray-700">
                    <svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                </div>
                <h3 class="text-gray-400 font-bold uppercase tracking-widest text-sm">No Active Missions</h3>
                <p class="text-gray-600 text-xs mt-1">Issue a new mission to begin neural processing.</p>
            </div>
            @endforelse
        </div>
    </div>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: #000; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #1f6feb; border-radius: 10px; }
</style>
