{{-- resources/views/livewire/components/header/parts/telemetry.blade.php --}}
{{-- Header v3 – telemetry badges: pill counts + glass toggles --}}

<div class="hidden lg:flex items-center gap-2 flex-wrap">

    {{-- Unread Messages Counter --}}
    <div class="relative group cursor-pointer" title="Unread messages: {{ $unreadMessageCount }}">
        <button class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 group-hover:border-red-500/30 group-hover:shadow-[0_0_10px_rgba(239,68,68,.2)] transition-all">
            <svg class="w-4 h-4 text-nexus-400 group-hover:text-red-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-3z"></path>
            </svg>
            @if($unreadMessageCount > 0)
                <span class="min-w-[16px] h-[16px] flex items-center justify-center px-1 text-[10px] font-bold bg-red-500 text-white rounded-full ring-2 ring-nexus-900 animate-count-pop">
                    {{ $unreadMessageCount > 99 ? '99+' : $unreadMessageCount }}
                </span>
            @endif
        </button>
    </div>

    {{-- Active Auto-Pilot Chats Counter --}}
    <div class="relative group cursor-pointer" title="Auto-pilot chats: {{ $autoPilotChatCount }}">
        <button class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 group-hover:border-accent-green/30 transition-all">
            <svg class="w-4 h-4 text-nexus-400 group-hover:text-accent-green transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
            @if($autoPilotChatCount > 0)
                <span class="min-w-[16px] h-[16px] flex items-center justify-center px-1 text-[10px] font-bold bg-accent-green text-white rounded-full ring-2 ring-nexus-900 animate-count-pop">
                    {{ $autoPilotChatCount }}
                </span>
            @endif
        </button>
    </div>

    {{-- Mute System Notifications Toggle --}}
    <div class="relative" x-data="{ muted: @js($systemMuted) }">
        <button
            type="button"
            @click="muted = !muted; $wire.set('systemMuted', muted)"
            class="p-2 rounded-full transition-all
                {{ $systemMuted
                    ? 'bg-accent-amber/15 border border-accent-amber/40 text-accent-amber shadow-[0_0_10px_rgba(245,158,11,.2)]'
                    : 'text-nexus-400 bg-nexus-700/40 border border-nexus-600/40 hover:text-accent-amber hover:border-accent-amber/40' }}"
            title="{{ $systemMuted ? 'Unmute system alerts' : 'Mute system alerts' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                @if($systemMuted)
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" clip-rule="evenodd"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"></path>
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"></path>
                @endif
            </svg>
        </button>
    </div>

    {{-- Filter View Dropdown --}}
    <div class="relative" x-data="{ filterOpen: false }">
        <button
            @click="filterOpen = !filterOpen"
            class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/40 text-xs text-nexus-300 hover:text-white hover:border-nexus-500/50 transition-all"
        >
            <svg class="w-3.5 h-3.5 text-nexus-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
            </svg>
            <span class="capitalize">{{ $viewFilter }}</span>
            <svg class="w-2.5 h-2.5 text-nexus-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </button>

        <div
            x-show="filterOpen"
            @click.away="filterOpen = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute right-0 mt-2 w-40 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-50 overflow-hidden"
            style="display: none;"
        >
            @foreach(['all' => 'All Chats', 'vip' => 'VIP Only', 'manual' => 'Manual Mode', 'awaiting' => 'Awaiting Approval', 'shadow' => 'Shadow Mode'] as $key => $label)
                <button
                    type="button"
                    wire:click="setViewFilter('{{ $key }}')"
                    class="w-full px-3 py-2 text-left text-xs text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors
                        {{ $viewFilter === $key ? 'bg-nexus-500/15 text-nexus-300 border-l-2 border-nexus-400' : '' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="w-px h-4 bg-nexus-700/30 hidden sm:block"></div>

    {{-- Real-Time Telemetry Toggle --}}
    <div class="relative" x-data="{ enabled: @js($telemetryEnabled) }">
        <button
            type="button"
            @click="
                enabled = !enabled;
                $wire.call('toggleTelemetry', enabled).then(() => {
                    if (enabled) { window.dispatchEvent(new Event('telemetry-enabled')); }
                    else        { window.dispatchEvent(new Event('telemetry-disabled')); }
                })
            "
            class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full text-xs font-medium transition-all border
                {{ $telemetryEnabled
                    ? 'bg-accent-cyan/15 border-accent-cyan/40 text-accent-cyan shadow-[0_0_12px_rgba(6,182,212,.2)]'
                    : 'bg-nexus-700/40 border-nexus-600/40 text-nexus-400 hover:text-accent-cyan' }}"
            title="Real-time telemetry: {{ $telemetryEnabled ? 'ON' : 'OFF' }}"
        >
            <span class="w-1.5 h-1.5 rounded-full {{ $telemetryEnabled ? 'bg-accent-cyan animate-pulse-slow' : 'bg-nexus-500' }}"></span>
            <span>{{ $telemetryEnabled ? 'RT' : 'Off' }}</span>
        </button>
    </div>

    {{-- Server Time Clock --}}
    <div class="hidden sm:flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/30 border border-nexus-700/40">
        <svg class="w-3.5 h-3.5 text-nexus-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span class="text-xs font-mono text-nexus-300">{{ $serverTime }}</span>
    </div>

</div>

{{-- Alpine telemetry store --}}
<script>
    function telemetryStore() {
        return {
            enabled: @js($telemetryEnabled),
            init() {
                window.addEventListener('telemetry-enabled',  () => this.enabled = true);
                window.addEventListener('telemetry-disabled', () => this.enabled = false);
            },
        }
    }
</script>
