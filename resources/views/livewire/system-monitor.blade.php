<div class="space-y-8" wire:poll.5s>
    <div class="flex items-center justify-between border-b border-gray-800 pb-4">
        <h2 class="text-2xl font-black text-white italic uppercase tracking-tighter flex items-center gap-3">
            <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            System Monitor
        </h2>
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
            <span class="text-xs font-bold text-green-500 uppercase tracking-widest">Live</span>
        </div>
    </div>

    {{-- Core Infrastructure Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        {{-- Database --}}
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 relative overflow-hidden group hover:border-blue-500/50 transition-colors">
            <div class="absolute -right-4 -top-4 w-20 h-20 bg-blue-500/10 rounded-full blur-2xl group-hover:bg-blue-500/20 transition-all"></div>
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                Database
            </h3>
            <span class="text-2xl font-black {{ $stats['database'] === 'Online' ? 'text-green-500' : 'text-red-500' }}">{{ $stats['database'] }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">MySQL PDO</span>
        </div>

        {{-- Redis --}}
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 relative overflow-hidden group hover:border-red-500/50 transition-colors">
            <div class="absolute -right-4 -top-4 w-20 h-20 bg-red-500/10 rounded-full blur-2xl group-hover:bg-red-500/20 transition-all"></div>
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                Redis
            </h3>
            <span class="text-2xl font-black {{ $stats['redis'] === 'Online' ? 'text-green-500' : 'text-red-500' }}">{{ $stats['redis'] }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">Cache + Queue</span>
        </div>

        {{-- WAHA --}}
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 relative overflow-hidden group hover:border-green-500/50 transition-colors">
            <div class="absolute -right-4 -top-4 w-20 h-20 bg-green-500/10 rounded-full blur-2xl group-hover:bg-green-500/20 transition-all"></div>
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                WAHA
            </h3>
            <span class="text-2xl font-black {{ $stats['waha'] === 'Online' ? 'text-green-500' : 'text-red-500' }}">{{ $stats['waha'] }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">WhatsApp API</span>
        </div>

        {{-- AI Model Hub --}}
        <div class="bg-[#161b22] border {{ ($stats['ai_active_keys'] ?? 0) > 0 ? 'border-blue-500/40' : 'border-red-500/40' }} rounded-xl p-5 relative overflow-hidden group hover:border-blue-500/70 transition-colors">
            <div class="absolute -right-4 -top-4 w-20 h-20 bg-blue-500/10 rounded-full blur-2xl group-hover:bg-blue-500/20 transition-all"></div>
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                AI Model Hub
            </h3>
            <span class="text-2xl font-black {{ ($stats['ai_active_keys'] ?? 0) > 0 ? 'text-blue-400' : 'text-red-500' }}">
                {{ $stats['ai_active_keys'] ?? 0 }} Active
            </span>
            @if(($stats['ai_cooldown_keys'] ?? 0) > 0)
                <span class="block text-[10px] text-orange-400 font-mono mt-1">{{ $stats['ai_cooldown_keys'] }} cooling down</span>
            @else
                <span class="block text-[10px] text-gray-600 font-mono mt-1">All keys healthy</span>
            @endif
        </div>

        {{-- Pusher --}}
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 relative overflow-hidden group hover:border-indigo-500/50 transition-colors">
            <div class="absolute -right-4 -top-4 w-20 h-20 bg-indigo-500/10 rounded-full blur-2xl group-hover:bg-indigo-500/20 transition-all"></div>
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Pusher
            </h3>
            <span class="text-2xl font-black {{ $stats['pusher'] === 'Configured' ? 'text-indigo-400' : 'text-red-500' }}">{{ $stats['pusher'] }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">Real-time Echo</span>
        </div>

        {{-- Pinecone --}}
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 relative overflow-hidden group hover:border-cyan-500/50 transition-colors">
            <div class="absolute -right-4 -top-4 w-20 h-20 bg-cyan-500/10 rounded-full blur-2xl group-hover:bg-cyan-500/20 transition-all"></div>
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                Pinecone
            </h3>
            <span class="text-2xl font-black {{ $stats['pinecone'] === 'Active' ? 'text-cyan-400' : 'text-red-500' }}">{{ $stats['pinecone'] }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">Vector Memory</span>
        </div>
    </div>

    {{-- Job Stats Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 group hover:border-yellow-500/50 transition-colors">
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2">Pending Jobs</h3>
            <span class="text-3xl font-black text-white">{{ $stats['pending_jobs'] }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">Queue Backlog</span>
        </div>
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 group hover:border-orange-500/50 transition-colors">
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2">Failed Jobs</h3>
            <span class="text-3xl font-black {{ $stats['failed_jobs'] > 0 ? 'text-orange-500' : 'text-white' }}">{{ $stats['failed_jobs'] }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">Requires Action</span>
        </div>
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 group hover:border-purple-500/50 transition-colors">
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2">CPU Load</h3>
            <span class="text-3xl font-black text-white">{{ number_format($stats['cpu_load'], 2) }}</span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">1 Min Avg</span>
        </div>
        <div class="bg-[#161b22] border border-gray-800 rounded-xl p-5 group hover:border-cyan-500/50 transition-colors">
            <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2">PHP Memory</h3>
            <span class="text-3xl font-black text-white">{{ number_format($stats['memory_usage'], 1) }}<span class="text-lg text-gray-500">MB</span></span>
            <span class="block text-[10px] text-gray-600 font-mono mt-1">Allocated</span>
        </div>
    </div>

    {{-- AI Model Hub: Key Pool Overview --}}
    <div class="bg-[#161b22] border border-gray-800 rounded-2xl overflow-hidden">
        <div class="p-5 border-b border-gray-800/70 flex items-center justify-between">
            <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest flex items-center gap-2">
                <span class="w-1 h-4 bg-blue-500 rounded-full"></span>
                AI Model Hub — Key Vault Overview
            </h3>
            <span class="text-[9px] text-gray-600 font-mono">AUTO-REFRESHES EVERY 5s</span>
        </div>

        @if($aiKeyPool->isEmpty())
            <div class="py-12 text-center">
                <p class="text-gray-600 text-xs font-mono">No API keys configured. Go to <span class="text-blue-400">System Settings → AI Model Hub</span> to add keys.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs font-mono">
                    <thead>
                        <tr class="text-[10px] text-gray-600 uppercase tracking-widest border-b border-gray-800">
                            <th class="text-left py-3 px-4">Provider</th>
                            <th class="text-left py-3 px-4">Slot</th>
                            <th class="text-left py-3 px-4">Status</th>
                            <th class="text-left py-3 px-4">Cooldown Until</th>
                            <th class="text-right py-3 px-4">Usage</th>
                            <th class="text-left py-3 px-4">Last Used</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-900">
                        @foreach($aiKeyPool as $key)
                        <tr class="hover:bg-white/[0.02] transition-colors {{ !$key->is_active ? 'opacity-40' : '' }}">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-gray-300 font-mono text-xs">{{ $key->provider->name ?? 'Unknown' }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 bg-gray-800 text-gray-300 rounded text-[9px] font-mono">#{{ $key->slot }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($key->is_active && !$key->cooldown_until)
                                    <span class="px-2 py-0.5 bg-green-500/20 text-green-400 rounded text-[8px] font-bold uppercase">Active</span>
                                @elseif($key->cooldown_until && $key->cooldown_until > now())
                                    <span class="px-2 py-0.5 bg-orange-500/20 text-orange-400 rounded text-[8px] font-bold uppercase animate-pulse">Cooldown</span>
                                @elseif(!$key->is_active)
                                    <span class="px-2 py-0.5 bg-gray-800 text-gray-600 rounded text-[8px] font-bold uppercase">Disabled</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-[9px] font-mono {{ $key->cooldown_until && $key->cooldown_until > now() ? 'text-orange-400' : 'text-gray-600' }}">
                                    {{ $key->cooldown_until && $key->cooldown_until > now() ? $key->cooldown_until->diffForHumans() : '—' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <span class="text-[9px] font-mono text-gray-400">{{ number_format($key->usage_count) }} calls</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-[9px] font-mono text-gray-600">{{ $key->last_used_at ? $key->last_used_at->diffForHumans() : 'Never' }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Summary totals --}}
            @php
                $totalKeys = $aiKeyPool->count();
                $activeKeys = $aiKeyPool->where('is_active', true)->where('cooldown_until', '<=', now())->count();
                $totalUsage = $aiKeyPool->sum('usage_count');
            @endphp
            <div class="p-4 border-t border-gray-800/50 grid grid-cols-3 gap-4 bg-black/20">
                <div class="text-center">
                    <p class="text-[9px] text-gray-600 uppercase font-mono tracking-widest">Total Keys</p>
                    <p class="text-lg font-black text-white">{{ $totalKeys }}</p>
                </div>
                <div class="text-center">
                    <p class="text-[9px] text-gray-600 uppercase font-mono tracking-widest">Active Keys</p>
                    <p class="text-lg font-black text-green-400">{{ $activeKeys }}</p>
                </div>
                <div class="text-center">
                    <p class="text-[9px] text-gray-600 uppercase font-mono tracking-widest">Total Usage</p>
                    <p class="text-lg font-black text-blue-400">{{ number_format($totalUsage) }}</p>
                </div>
            </div>
        @endif
    </div

</div>