<div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-[9px] text-gray-500 font-mono uppercase tracking-widest mt-2 md:mt-0">
    <!-- Infrastructure -->
    <div class="flex items-center gap-1.5" title="MySQL Database">
        <span class="w-1.5 h-1.5 rounded-full {{ $dbStatus ? 'bg-emerald-500' : 'bg-red-500 animate-pulse' }}"></span>
        SQL: {{ $dbStatus ? 'ON' : 'OFF' }}
    </div>
    <div class="flex items-center gap-1.5" title="Redis Cache/Socket">
        <span class="w-1.5 h-1.5 rounded-full {{ $redisStatus ? 'bg-blue-500' : 'bg-red-500 animate-pulse' }}"></span>
        REDIS: {{ $redisStatus ? 'ON' : 'OFF' }}
    </div>
    <div class="flex items-center gap-1.5" title="Pusher/WebSocket">
        <span class="w-1.5 h-1.5 rounded-full {{ $pusherStatus ? 'bg-indigo-500' : 'bg-red-500 animate-pulse' }}"></span>
        PUSH: {{ $pusherStatus ? 'ON' : 'OFF' }}
    </div>

    <!-- External Services -->
    <div class="flex items-center gap-1.5" title="Pinecone Vector Memory">
        <span class="w-1.5 h-1.5 rounded-full {{ $pineconeStatus ? 'bg-cyan-400' : 'bg-red-500 animate-pulse' }}"></span>
        PINE: {{ $pineconeStatus ? 'ON' : 'OFF' }}
    </div>
    <div class="flex items-center gap-1.5" title="AI Model Hub Status">
        <span class="w-1.5 h-1.5 rounded-full {{ $aiHubStatus ? ($aiCooldownCount > 0 ? 'bg-orange-500 animate-bounce' : 'bg-blue-500 animate-pulse') : 'bg-red-500' }}"></span>
        AI HUB: {{ $aiHubStatus ? ($aiCooldownCount > 0 ? 'COOLDOWN' : 'ACTIVE') : 'OFFLINE' }}
        @if($aiCooldownCount > 0)
            <span class="text-[8px] text-amber-500">({{ $aiCooldownCount }} COOLDOWN)</span>
        @endif
    </div>

    <!-- Communication -->
    <div class="flex items-center gap-1.5" title="WAHA WhatsApp Engine">
        <span class="w-1.5 h-1.5 rounded-full {{ $wahaStatus ? 'bg-green-500 shadow-[0_0_5px_rgba(34,197,94,0.5)]' : 'bg-red-500' }}"></span>
        WHATSAPP: {{ $wahaStatus ? 'LIVE' : 'DEAD' }}
    </div>
</div>
