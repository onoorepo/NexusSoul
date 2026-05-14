<div class="space-y-8" wire:poll.5s>
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <h1 class="text-3xl font-black text-white italic uppercase tracking-tighter flex items-center gap-3">
            <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            Strategic Toolbox Explorer
        </h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Available Tools Specs -->
        <div class="lg:col-span-1 space-y-6">
            <h2 class="text-xs font-black text-gray-500 uppercase tracking-[0.2em] mb-4 flex items-center gap-2">
                <span class="w-1.5 h-4 bg-blue-600 rounded-full"></span>
                Protocol Specifications
            </h2>
            <div class="space-y-4">
                @foreach($toolSpecs as $spec)
                    <div class="nexus-border bg-[#161b22] p-5 rounded-xl transition-all hover:border-blue-500/50 group">
                        <div class="flex justify-between items-start mb-3">
                            <h3 class="text-sm font-black text-blue-400 font-mono tracking-tighter uppercase group-hover:text-blue-300 transition-colors">{{ $spec['name'] }}</h3>
                            <span class="text-[8px] bg-blue-500/10 text-blue-500 px-1.5 py-0.5 rounded border border-blue-500/20 font-bold">READY</span>
                        </div>
                        <p class="text-xs text-gray-500 leading-relaxed mb-4">{{ $spec['description'] }}</p>

                        <div class="space-y-2">
                            <span class="text-[9px] font-black text-gray-600 uppercase tracking-widest">Parameters:</span>
                            @foreach($spec['parameters']['properties'] as $param => $details)
                                <div class="flex items-center gap-2 text-[10px] font-mono">
                                    <span class="text-gray-400">{{ $param }}</span>
                                    <span class="text-gray-700">──</span>
                                    <span class="text-gray-600 italic">{{ $details['description'] ?? 'No description available' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Live Execution Feed -->
        <div class="lg:col-span-2 space-y-6">
            <h2 class="text-xs font-black text-gray-500 uppercase tracking-[0.2em] mb-4 flex items-center gap-2">
                <span class="w-1.5 h-4 bg-green-600 rounded-full"></span>
                Global Execution Telemetry
            </h2>
            <div class="nexus-border bg-[#0d1117] rounded-xl overflow-hidden">
                <div class="p-4 bg-gray-800/20 border-b border-gray-800 flex justify-between items-center">
                    <span class="text-[10px] font-mono text-gray-500 uppercase">Live Uplink Stream</span>
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                        <span class="text-[9px] font-mono text-green-500 uppercase font-black">Syncing...</span>
                    </div>
                </div>
                <div class="divide-y divide-gray-800/50 max-h-[800px] overflow-y-auto custom-scrollbar">
                    @foreach($executions as $exe)
                        <div class="p-4 hover:bg-gray-800/10 transition-colors">
                            <div class="flex justify-between items-start gap-4">
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded bg-blue-500/5 border border-blue-500/20 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-blue-500/70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-black text-white uppercase tracking-tight">{{ $exe->content['functionCall']['name'] ?? 'Unknown Tool' }}</span>
                                            <span class="text-[9px] text-gray-600 font-mono">TASK #{{ $exe->task_id }}</span>
                                        </div>
                                        <div class="text-[10px] text-gray-500 font-mono mt-1">
                                            ARGS: {{ json_encode($exe->content['functionCall']['args'] ?? []) }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-[9px] text-gray-600 font-mono">{{ $exe->created_at->format('H:i:s.v') }}</div>
                                    <div class="mt-1">
                                        @php $result = \App\Models\AgentTaskStep::where('task_id', $exe->task_id)->where('step_number', $exe->step_number)->where('type', 'TOOL_RESULT')->first(); @endphp
                                        @if($result)
                                            <span class="text-[8px] bg-green-500/10 text-green-400 px-1.5 py-0.5 rounded border border-green-500/20 font-black tracking-tighter uppercase">Success</span>
                                        @else
                                            <span class="text-[8px] bg-yellow-500/10 text-yellow-400 px-1.5 py-0.5 rounded border border-yellow-500/20 font-black tracking-tighter uppercase">Processing</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    @if($executions->isEmpty())
                        <div class="p-12 text-center text-gray-600 font-mono italic text-sm">
                            Waiting for neural activity...
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: #000; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #1f6feb; border-radius: 10px; }
</style>
