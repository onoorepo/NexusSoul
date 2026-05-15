{{-- resources/views/livewire/components/footer/parts/ai-hub-stats.blade.php --}}
{{-- Footer v3 – Col 2: AI Hub pod. Progress bars, heat meters, cost chips. --}}

<div class="flex items-center gap-2 md:gap-3 flex-wrap justify-center">

    {{-- 6. AI Hub Latency Ping (tiny bar) --}}
    <div class="flex items-center gap-1.5" title="Last AI call: {{ $aiHubLatencyMs }}ms">
        <svg class="w-3 h-3 text-accent-purple flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
        </svg>
        <div class="w-6 h-1.5 bg-nexus-800 rounded-full overflow-hidden">
            <div
                class="h-full {{ $aiHubLatencyMs > 2000 ? 'bg-accent-red' : ($aiHubLatencyMs > 1000 ? 'bg-accent-amber' : 'bg-accent-purple') }} transition-all"
                style="width: {{ min(($aiHubLatencyMs / 3000) * 100, 100) }}%"></div>
        </div>
        <span class="text-[9px] text-accent-purple font-mono w-10 text-right">{{ $aiHubLatencyMs }}ms</span>
    </div>

    {{-- 7. Pinecone Health Pulse --}}
    <div class="flex items-center gap-1.5" title="Pinecone Vector DB: {{ $pineconeHealthy ? 'CONNECTED' : 'DISCONNECTED' }}">
        <span class="text-[9px] text-nexus-500 hidden sm:inline">VDB</span>
        <div class="relative">
            <div class="w-2.5 h-2.5 rounded-full {{ $pineconeHealthy ? 'bg-accent-green' : 'bg-accent-red' }}"></div>
            @if($pineconeHealthy)
                <div class="absolute inset-0 w-2.5 h-2.5 rounded-full bg-accent-green animate-ping"></div>
            @endif
        </div>
        <span class="text-[9px] {{ $pineconeHealthy ? 'text-accent-green' : 'text-accent-red' }} font-mono hidden sm:inline">
            {{ $pineconeHealthy ? 'OK' : 'DOWN' }}
        </span>
    </div>

    {{-- 8. Latest Cosine Score --}}
    <div class="hidden sm:flex items-center gap-1.5" title="Latest RAG Cosine Similarity: {{ $latestCosineScore }}%">
        <svg class="w-3 h-3 text-accent-amber flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
        </svg>
        <span class="text-[9px] text-accent-amber font-mono">{{ $latestCosineScore }}%</span>
    </div>

    {{-- 9. Memory Decay Count --}}
    <div class="hidden md:flex items-center gap-1.5" title="Vectors flagged for decay cleanup: {{ $memoryDecayCount }}">
        <svg class="w-3 h-3 text-orange-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
        </svg>
        <span class="text-[9px] {{ $memoryDecayCount > 0 ? 'text-accent-red' : 'text-orange-400' }} font-mono">{{ $memoryDecayCount }} decay</span>
    </div>

    {{-- 10. Vector Cache Hit Rate --}}
    <div class="hidden lg:flex items-center gap-1.5" title="AI Cache Hit Rate: {{ $vectorCacheHitRate }}%">
        <svg class="w-3 h-3 text-accent-green flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
        </svg>
        <div class="w-8 h-1.5 bg-nexus-800 rounded-full overflow-hidden">
            <div class="h-full bg-accent-green transition-all" style="width: {{ $vectorCacheHitRate }}%"></div>
        </div>
        <span class="text-[9px] text-accent-green font-mono w-10 text-right">{{ number_format($vectorCacheHitRate, 1) }}%</span>
    </div>

    <div class="w-px h-3 bg-nexus-700/30 hidden sm:block"></div>

    {{-- 26. Daily Token Cost --}}
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full
        {{ $dailyTokenCost > 10 ? 'bg-accent-red/15 border border-accent-red/30 text-accent-red' : ($dailyTokenCost > 5 ? 'bg-amber-900/20 border border-amber-500/30 text-amber-400' : 'bg-yellow-900/20 border border-yellow-500/20 text-yellow-400') }}"
        title="Today's AI spend: ${{ number_format($dailyTokenCost, 4) }} USD">
        <svg class="w-3 h-3 text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span class="text-[9px] font-mono">${{ number_format($dailyTokenCost, 2) }}</span>
    </div>

    {{-- 27. Key Pool Depletion % (min bar) --}}
    <div class="hidden sm:flex items-center gap-1.5" title="API Key Pool: {{ $keyPoolDepletionPercent }}% depleted">
        <span class="text-[9px] text-nexus-500">Keys</span>
        <div class="w-8 h-1.5 bg-nexus-800 rounded-full overflow-hidden">
            <div
                class="h-full {{ $keyPoolDepletionPercent > 80 ? 'bg-accent-red' : ($keyPoolDepletionPercent > 50 ? 'bg-accent-amber' : 'bg-accent-green') }} transition-all"
                style="width: {{ $keyPoolDepletionPercent }}%"></div>
        </div>
        <span class="text-[9px] {{ $keyPoolDepletionPercent > 80 ? 'text-accent-red' : 'text-accent-green' }} font-mono w-8 text-right">{{ $keyPoolDepletionPercent }}%</span>
    </div>

    {{-- 28. Monthly Token Budget --}}
    <div class="hidden md:flex items-center gap-1.5" title="Monthly Token Budget: {{ $monthlyTokenBudgetUsed }}% of budget used">
        <span class="text-[9px] text-nexus-500">Bud</span>
        <div class="w-10 h-1.5 bg-nexus-800 rounded-full overflow-hidden">
            <div
                class="h-full {{ $monthlyTokenBudgetUsed > 90 ? 'bg-accent-red' : ($monthlyTokenBudgetUsed > 70 ? 'bg-accent-amber' : 'bg-blue-500') }} transition-all"
                style="width: {{ min($monthlyTokenBudgetUsed, 100) }}%"></div>
        </div>
        <span class="text-[9px] text-blue-400 font-mono w-8 text-right">{{ number_format($monthlyTokenBudgetUsed, 1) }}%</span>
    </div>

    {{-- 29. Key Cooldown Timer --}}
    <div class="hidden lg:flex items-center gap-1.5" title="{{ $keysInCooldown }} key(s) in rate-limit cooldown, next available: {{ $cooldownTimer }}">
        <svg class="w-3 h-3 text-accent-amber flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span class="text-[9px] {{ $cooldownTimer !== '00:00' ? 'text-accent-amber animate-pulse-slow' : 'text-nexus-500' }} font-mono tabular-nums">
            {{ $cooldownTimer }}
        </span>
    </div>

    {{-- 30. FinOps Emergency Stop Banner --}}
    @if($finOpsEmergency)
        <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-red-500/15 border border-red-500/35 text-accent-red font-bold animate-pulse-slow"
             title="FINOP EMERGENCY: Daily budget threshold breached! Cost: ${{ number_format($dailyTokenCost, 2) }}, Threshold: ${{ $dailyBudgetThreshold }}">
            <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <span class="text-[9px]">BUDGET BREACHED</span>
        </div>
    @endif

</div>
