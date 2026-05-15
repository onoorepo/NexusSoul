{{-- resources/views/livewire/footer-status.blade.php --}}
{{-- Footer v3 – service status pill row. Glass chips with dot indicators. --}}

<div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-[9px] font-mono uppercase tracking-wider">
    {{-- Infrastructure --}}
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-nexus-700/40 border border-nexus-700/50" title="MySQL Database">
        <span class="w-1.5 h-1.5 rounded-full {{ $dbStatus ? 'bg-accent-green animate-pulse-slow' : 'bg-accent-red' }}"></span>
        <span class="text-nexus-300">MySQL</span>
        <span class="{{ $dbStatus ? 'text-accent-green' : 'text-accent-red' }}">{{ $dbStatus ? 'ON' : 'OFF' }}</span>
    </div>
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-nexus-700/40 border border-nexus-700/50" title="Redis Cache/Socket">
        <span class="w-1.5 h-1.5 rounded-full {{ $redisStatus ? 'bg-blue-500 animate-pulse-slow' : 'bg-accent-red' }}"></span>
        <span class="text-nexus-300">Redis</span>
        <span class="{{ $redisStatus ? 'text-blue-400' : 'text-accent-red' }}">{{ $redisStatus ? 'ON' : 'OFF' }}</span>
    </div>
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-nexus-700/40 border border-nexus-700/50" title="Pusher/WebSocket">
        <span class="w-1.5 h-1.5 rounded-full {{ $pusherStatus ? 'bg-indigo-500 animate-pulse-slow' : 'bg-accent-red' }}"></span>
        <span class="text-nexus-300">Push</span>
        <span class="{{ $pusherStatus ? 'text-indigo-400' : 'text-accent-red' }}">{{ $pusherStatus ? 'ON' : 'OFF' }}</span>
    </div>

    {{-- External Services --}}
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-nexus-700/40 border border-nexus-700/50" title="Pinecone Vector Memory">
        <span class="w-1.5 h-1.5 rounded-full {{ $pineconeStatus ? 'bg-accent-cyan' : 'bg-accent-red' }}"></span>
        <span class="text-nexus-300">Vector</span>
        <span class="{{ $pineconeStatus ? 'text-accent-cyan' : 'text-accent-red' }}">{{ $pineconeStatus ? 'ON' : 'OFF' }}</span>
    </div>
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-nexus-700/40 border border-nexus-700/50" title="AI Model Hub Status">
        <span class="w-1.5 h-1.5 rounded-full {{ $aiHubStatus ? ($aiCooldownCount > 0 ? 'bg-accent-amber animate-pulse-slow' : 'bg-blue-500 animate-pulse-slow') : 'bg-accent-red' }}"></span>
        <span class="text-nexus-300">AI Hub</span>
        <span class="{{ $aiHubStatus ? ($aiCooldownCount > 0 ? 'text-accent-amber' : 'text-blue-400') : 'text-accent-red' }}">
            {{ $aiHubStatus ? ($aiCooldownCount > 0 ? 'COOLDOWN' : 'ACTIVE') : 'OFFLINE' }}
        </span>
        @if($aiCooldownCount > 0)
            <span class="text-[8px] text-accent-amber">({{ $aiCooldownCount }})</span>
        @endif
    </div>

    {{-- Communication --}}
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-nexus-700/40 border border-nexus-700/50" title="WAHA WhatsApp Engine">
        <span class="w-1.5 h-1.5 rounded-full {{ $wahaStatus ? 'bg-accent-green shadow-[0_0_6px_rgba(34,197,94,.5)]' : 'bg-accent-red' }}"></span>
        <span class="text-nexus-300">WAHA</span>
        <span class="{{ $wahaStatus ? 'text-accent-green' : 'text-accent-red' }}">{{ $wahaStatus ? 'LIVE' : 'DEAD' }}</span>
    </div>
</div>
