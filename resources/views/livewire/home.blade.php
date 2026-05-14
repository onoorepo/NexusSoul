<div class="space-y-10">
    <!-- Header Hero Section -->
    <div class="relative overflow-hidden nexus-card p-10 flex flex-col md:flex-row items-center justify-between gap-8 border-l-4 border-l-blue-600">
        <div class="relative z-10 space-y-4">
            <h1 class="text-4xl font-black tracking-tighter text-white">NEXUS<span class="text-blue-500">SOUL</span> CORE</h1>
            <p class="text-gray-400 max-w-lg leading-relaxed">
                Welcome back, <span class="text-white font-bold">Hedra</span>. Your autonomous AI fleet is active.
                Monitoring <span class="text-blue-400 font-mono">{{ $stats['contacts'] }}</span> nodes across the WhatsApp network.
            </p>
            <div class="flex gap-4">
                <a href="{{ route('tasks') }}" class="nexus-gradient px-6 py-2 rounded-lg font-bold text-sm hover:scale-105 transition-transform">LAUNCH MISSION</a>
                <div class="px-6 py-2 rounded-lg border border-gray-700 bg-gray-800/50 font-mono text-xs flex items-center gap-2">
                    <span class="w-2 h-2 bg-green-500 rounded-full animate-ping"></span> ENGINE: v1.0.4-STABLE
                </div>
            </div>
        </div>
        <div class="opacity-20 md:opacity-100">
            <svg class="w-48 h-48 text-blue-500/20" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path></svg>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach([
            ['label' => 'Network Nodes', 'val' => $stats['contacts'], 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857', 'color' => 'blue'],
            ['label' => 'Active Flows', 'val' => $stats['active_chats'], 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z', 'color' => 'green'],
            ['label' => 'Auto-Missions', 'val' => $stats['pending_tasks'], 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z', 'color' => 'purple'],
            ['label' => 'Data Packets', 'val' => $stats['total_messages'], 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'color' => 'orange'],
        ] as $item)
        <div class="nexus-card p-6 group hover:border-{{ $item['color'] }}-500/50 transition-colors">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">{{ $item['label'] }}</p>
                    <h3 class="text-3xl font-black mt-1 group-hover:text-{{ $item['color'] }}-400 transition-colors">{{ $item['val'] }}</h3>
                </div>
                <div class="p-2 bg-{{ $item['color'] }}-500/10 rounded-lg text-{{ $item['color'] }}-500">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"></path></svg>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Quick Access Matrix -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-xl font-bold text-white flex items-center gap-2">
                    <span class="w-2 h-6 bg-blue-600 rounded"></span> Recent Intelligence
                </h3>
                <a href="{{ route('contacts') }}" class="text-xs text-blue-500 hover:underline">VIEW ALL NODES →</a>
            </div>
            <div class="nexus-card overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-800/50 text-[10px] uppercase text-gray-500 font-bold">
                        <tr>
                            <th class="p-4 border-b border-gray-800">Node Identity</th>
                            <th class="p-4 border-b border-gray-800">Status</th>
                            <th class="p-4 border-b border-gray-800 text-right">Access</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/50">
                        @forelse($recent_contacts as $c)
                        <tr class="hover:bg-blue-500/5 transition">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded bg-gray-800 flex items-center justify-center font-bold text-blue-500 text-xs">
                                        {{ substr($c->name ?? 'U', 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-white">{{ $c->name ?? 'Unknown Node' }}</p>
                                        <p class="text-[10px] text-gray-500 font-mono">{{ $c->phone_number }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase border {{ $c->engagement_mode == 'auto' ? 'border-green-500/30 text-green-500 bg-green-500/5' : 'border-blue-500/30 text-blue-400 bg-blue-500/5' }}">
                                    {{ $c->engagement_mode }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <a href="{{ route('chat.cockpit', $c->conversations->first()->id ?? 1) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-600/10 text-blue-500 hover:bg-blue-600 hover:text-white transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="p-10 text-center text-gray-600 italic text-sm">No nodes detected in current session.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <span class="w-2 h-6 bg-purple-600 rounded"></span> Agent Core
            </h3>
            <div class="nexus-card p-6 space-y-6 relative overflow-hidden group">
                <div class="absolute -right-10 -bottom-10 text-purple-500/5 group-hover:scale-110 transition-transform duration-500">
                    <svg class="w-40 h-48" fill="currentColor" viewBox="0 0 24 24"><path d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
                <div class="space-y-2 relative z-10">
                    <p class="text-sm font-bold text-purple-400">Autonomous Outreach</p>
                    <p class="text-xs text-gray-500 leading-relaxed">Execute complex multi-step missions like market research, bulk personalization, or smart lead generation.</p>
                </div>
                <a href="{{ route('tasks') }}" class="relative z-10 w-full block text-center py-3 bg-purple-600 hover:bg-purple-500 text-white rounded-xl font-bold text-xs tracking-widest transition-all shadow-lg shadow-purple-900/20">
                    NEW MISSION INTERFACE
                </a>
            </div>

            <div class="nexus-card p-4 flex items-center gap-4 border-dashed border-gray-700">
                <div class="p-2 bg-orange-500/10 rounded-lg text-orange-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-bold">Memory Health</p>
                    <p class="text-[10px] text-gray-500 font-mono italic">Pinecone Vectors Sync: OK</p>
                </div>
            </div>
        </div>
    </div>
</div>
