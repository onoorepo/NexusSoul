{{-- resources/views/livewire/components/footer/parts/server-stats.blade.php --}}
{{-- Footer v3 – Col 1: Server pod. Pill badges, status dots, progress bars. --}}

<div class="flex items-center gap-2 md:gap-3 flex-wrap">
    @php use Illuminate\Support\Str; @endphp

    {{-- 1. CPU Sparkline pill --}}
    <div class="flex items-center gap-1.5 px-2 py-1 rounded-full bg-nexus-700/40 border border-nexus-600/30" title="CPU Load: {{ $loadAverage[0] }} (1m)">
        <span class="text-[9px] text-nexus-500 uppercase tracking-wider hidden sm:inline">CPU</span>
        <div class="w-8 h-3">
            <x-footer.sparkline :data="$cpuHistory" color="cyan" :height="12" :width="32" />
        </div>
        <span class="text-[9px] text-accent-cyan w-8 text-right font-mono">{{ $loadAverage[0] }}</span>
    </div>

    {{-- 2. RAM Usage Badge --}}
    <div class="hidden sm:flex items-center gap-1.5 px-2 py-1 rounded-full bg-nexus-700/40 border border-l-2
        {{ $ramUsagePercent > 85 ? 'border-l-red-500 border-red-500/30' : ($ramUsagePercent > 70 ? 'border-l-accent-amber border-amber-500/30' : 'border-l-accent-green border-green-500/30') }}"
        title="RAM: {{ $ramUsedMb }}MB / {{ $ramTotalMb }}MB ({{ $ramUsagePercent }}%)">
        <svg class="w-3 h-3 text-nexus-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
        </svg>
        <span class="text-[9px] {{ $ramUsagePercent > 85 ? 'text-accent-red' : ($ramUsagePercent > 70 ? 'text-accent-amber' : 'text-accent-green') }} font-mono">
            {{ $ramUsagePercent }}%
        </span>
    </div>

    {{-- 3. Redis Cache Memory #3 --}}
    <div class="hidden md:flex items-center gap-1.5 px-2 py-1 rounded-full bg-nexus-700/40 border border-nexus-600/30"
         title="Redis Memory: {{ $redisMemoryUsed }}">
        <svg class="w-3 h-3 text-accent-purple flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
        <span class="text-[9px] text-accent-purple font-mono truncate max-w-[60px]" title="{{ $redisMemoryUsed }}">{{ $redisMemoryUsed }}</span>
    </div>

    {{-- 4. Active Queue Workers --}}
    <div class="hidden lg:flex items-center gap-1.5 px-2 py-1 rounded-full bg-nexus-700/40 border border-nexus-600/30"
         title="Active Horizon Workers: {{ $activeQueueWorkers }}">
        <svg class="w-3 h-3 text-accent-amber flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
        <span class="text-[9px] text-accent-amber font-mono">{{ $activeQueueWorkers }} w</span>
    </div>

    {{-- 5. Load Average Triple --}}
    <div class="flex items-center gap-0.5 px-2 py-1 rounded-full bg-nexus-700/40 border border-nexus-600/30" title="Load Avg: 1m={{ $loadAverage[0] }}, 5m={{ $loadAverage[1] }}, 15m={{ $loadAverage[2] }}">
        <div class="flex gap-0.5">
            <span class="w-4 text-center text-[9px] font-mono {{ $loadAverage[0] > 2 ? 'text-accent-red' : ($loadAverage[0] > 1 ? 'text-accent-amber' : 'text-accent-green') }}">{{ $loadAverage[0] }}</span>
            <span class="w-4 text-center text-[9px] font-mono {{ $loadAverage[1] > 2 ? 'text-accent-red' : ($loadAverage[1] > 1 ? 'text-accent-amber' : 'text-accent-green') }}">{{ $loadAverage[1] }}</span>
            <span class="w-4 text-center text-[9px] font-mono {{ $loadAverage[2] > 2 ? 'text-accent-red' : ($loadAverage[2] > 1 ? 'text-accent-amber' : 'text-accent-green') }}">{{ $loadAverage[2] }}</span>
        </div>
    </div>

    <div class="w-px h-3 bg-nexus-700/30 hidden sm:block"></div>

    {{-- 11. WAHA Ping (green pulse dot) --}}
    <div class="flex items-center gap-1" title="WAHA API Latency: {{ $wahaPingMs }}ms, Status: {{ $wahaHealthy ? 'OK' : 'DOWN' }}">
        <span class="text-[9px] text-nexus-500 hidden sm:inline">WAHA</span>
        <div class="relative">
            <div class="w-2.5 h-2.5 rounded-full {{ $wahaHealthy ? 'bg-accent-green' : 'bg-accent-red' }}"></div>
            @if($wahaHealthy)
                <div class="absolute inset-0 w-2.5 h-2.5 rounded-full bg-accent-green animate-ping"></div>
            @endif
        </div>
        <span class="text-[9px] {{ $wahaHealthy ? 'text-accent-green' : 'text-accent-red' }} font-mono w-10 text-right">{{ $wahaPingMs }}ms</span>
    </div>

    {{-- 12. Webhook Ingestion Ticker --}}
    <div class="hidden md:flex items-center gap-1" title="Webhooks/min: {{ $webhooksPerMinute }}">
        <svg class="w-3 h-3 text-pink-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
        </svg>
        <span class="text-[9px] text-pink-300 font-mono">{{ $webhooksPerMinute }}/m</span>
    </div>

    {{-- 13. Active LID Session --}}
    <div class="hidden lg:flex items-center gap-1" title="Active LID Session: {{ $activeLidSession }}">
        <svg class="w-3 h-3 text-accent-cyan flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
        </svg>
        <span class="text-[9px] text-accent-cyan font-mono truncate max-w-[80px]">{{ Str::limit($activeLidSession, 12) }}</span>
    </div>

    {{-- 14. Pending Outbound Messages --}}
    <div class="hidden xl:flex items-center gap-1" title="Pending outbound: {{ $pendingOutboundMessages }} messages in queue">
        <svg class="w-3 h-3 text-orange-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <span class="text-[9px] {{ $pendingOutboundMessages > 100 ? 'text-accent-red' : 'text-orange-400' }} font-mono">{{ $pendingOutboundMessages }} q</span>
    </div>

    {{-- 15. WAHA Rate Limit (mini bar) --}}
    <div class="hidden 2xl:flex items-center gap-1" title="WAHA Rate Limit: {{ $wahaRateLimitRemaining }} / {{ $wahaRateLimitMax }}">
        <svg class="w-3 h-3 text-indigo-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <div class="w-10 h-1.5 bg-nexus-800 rounded-full overflow-hidden">
            <div
                class="h-full transition-all
                    {{ $wahaRateLimitRemaining < 20 ? 'bg-accent-red' : ($wahaRateLimitRemaining < 50 ? 'bg-accent-amber' : 'bg-accent-green') }}"
                style="width: {{ ($wahaRateLimitRemaining / max($wahaRateLimitMax, 1)) * 100 }}%"></div>
        </div>
        <span class="text-[9px] text-indigo-300 font-mono w-8">{{ $wahaRateLimitRemaining }}</span>
    </div>
</div>
