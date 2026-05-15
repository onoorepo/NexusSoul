{{-- resources/views/livewire/components/header/parts/controls.blade.php --}}
{{-- Header v3 – controls: glass toggles + crisis shake --}}

<div class="flex items-center gap-2 flex-wrap">

    {{-- Cycle Theme Toggle --}}
    <div class="relative" x-data="{ themeMenu: false }">
        <button
            @click="themeMenu = !themeMenu"
            class="p-2 rounded-lg text-nexus-400 hover:text-white bg-nexus-700/40 border border-nexus-600/40 hover:border-nexus-500/40 transition-all"
            title="Cycle Theme"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
            </svg>
        </button>

        <div
            x-show="themeMenu"
            @click.away="themeMenu = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
            class="absolute right-0 mt-2 w-32 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-50 overflow-hidden"
            style="display: none;"
        >
            @foreach(['matrix' => 'Matrix Green', 'mono' => 'Mono Dark', 'cyber' => 'Cyber Blue'] as $theme => $label)
                <button
                    wire:click="cycleTheme('{{ $theme }}')"
                    wire:loading.attr="disabled"
                    wire:target="cycleTheme"
                    class="w-full px-3 py-2 text-left text-xs transition-all duration-150
                        {{ $theme === $this->theme ? 'bg-nexus-500/15 text-nexus-300 border-l-2 border-nexus-400 shadow-[inset_0_0_8px_rgba(59,130,246,.15)]' : 'text-nexus-400 hover:bg-nexus-700/60 hover:text-white' }}">
                    @if($theme === $this->theme)
                        <span class="absolute left-0 top-0 w-1 h-full bg-nexus-400 rounded-r"></span>
                    @endif
                    <span class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full
                            {{ $theme === 'matrix' ? 'bg-accent-green' : '' }}
                            {{ $theme === 'mono'   ? 'bg-nexus-400'  : '' }}
                            {{ $theme === 'cyber'  ? 'bg-nexus-400'  : '' }}"></span>
                        {{ $label }}
                    </span>
                    @if($theme === $this->theme)
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-nexus-400">✓</span>
                    @endif
                </button>
                {{-- Shimmer loading bar --}}
                <span wire:loading wire:target="cycleTheme" class="block h-0.5 shimmer-skeleton"></span>
            @endforeach
        </div>
    </div>

    {{-- Toggle Compact View --}}
    <button
        wire:click="toggleCompact"
        {{-- Skeleton shimmer on loading --}}
        <span wire:loading wire:target="toggleCompact" class="block h-px shimmer-skeleton absolute bottom-0 left-0 right-0"></span>
        class="p-2 rounded-lg text-nexus-400 hover:text-white bg-nexus-700/40 border border-nexus-600/40 hover:border-accent-cyan/40 transition-all"
        title="Toggle Compact Mode"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            @if($isCompact)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
            @else
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            @endif
        </svg>
    </button>

    {{-- Toggle Blur/Privacy Mode --}}
    <button
        wire:click="toggleBlur"
        class="p-2 rounded-lg transition-all
            {{ $isBlurred
                ? 'bg-accent-green/15 border border-accent-green/40 text-accent-green shadow-[0_0_12px_rgba(34,197,94,.2)]'
                : 'text-nexus-400 bg-nexus-700/40 border border-nexus-600/40 hover:text-accent-green hover:border-accent-green/40' }}"
        title="{{ $isBlurred ? 'Disable Blur' : 'Enable Blur/Privacy' }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            @if($isBlurred)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
            @else
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
            @endif
        </svg>
    </button>

    {{-- System Monitor quick-link --}}
    <a
        href="{{ route('monitor') }}"
        class="p-2 rounded-lg text-nexus-400 hover:text-white bg-nexus-700/40 border border-nexus-600/40 hover:border-accent-green/40 transition-all"
        title="System Monitor"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
        </svg>
    </a>

    {{-- Crisis Control Dropdown --}}
    <div class="relative" x-data="{ crisisOpen: false, confirm: {
        kill: false, copilot: false, shadow: false, dnd: false, throttle: false
    } }">
        <button
            @click="crisisOpen = !crisisOpen"
            class="p-2 rounded-lg text-accent-red hover:text-red-300 bg-red-500/10 border border-red-500/30 hover:border-red-400 transition-all shadow-[0_0_12px_rgba(239,68,68,.15)]"
            title="Crisis Control"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
     
...[omitted 29798 bytes sha1=adb21f34d26e field=message]
    </div>

    {{-- 45. Toggle Compact View (pre-existing) --}}
    <button
        wire:click="toggleCompact"
        class="p-2 rounded-lg text-gray-400 hover:text-white bg-gray-800/50 border border-gray-700/50 hover:border-cyan-500/30 transition-all"
        title="Toggle Compact Mode"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            @if($isCompact)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
            @else
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            @endif
        </svg>
    </button>

    {{-- 46. Toggle Blur/Privacy Mode (pre-existing) --}}
    <button
        wire:click="toggleBlur"
        class="p-2 rounded-lg transition-colors
            {{ $isBlurred
                ? 'bg-green-500/20 border border-green-500/30 text-green-400'
                : 'text-gray-400 bg-gray-800/50 border border-gray-700/50 hover:text-green-400 hover:border-green-500/30' }}"
        title="{{ $isBlurred ? 'Disable Blur' : 'Enable Blur/Privacy' }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            @if($isBlurred)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
            @else
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
            @endif
        </svg>
    </button>

    {{-- System Monitor quick-link (pre-existing) --}}
    <a
        href="{{ route('monitor') }}"
        class="p-2 rounded-lg text-gray-400 hover:text-white bg-gray-800/50 border border-gray-700/50 hover:border-emerald-500/30 transition-all"
        title="System Monitor"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
        </svg>
    </a>

    {{-- Crisis Control Dropdown (pre-existing) --}}
    <div class="relative" x-data="{ crisisOpen: false, confirm: {
        kill: false, copilot: false, shadow: false, dnd: false, throttle: false
    } }">
        <button
            @click="crisisOpen = !crisisOpen"
            class="p-2 rounded-lg text-red-400 hover:text-red-300 bg-red-500/10 border border-red-500/30 hover:border-red-400 transition-all"
            title="Crisis Control"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </button>

        <div
            x-show="crisisOpen"
            @click.away="crisisOpen = false"
            x-transition
            class="absolute right-0 mt-2 w-64 rounded-xl bg-[#0F172A] border border-red-500/30 shadow-2xl backdrop-blur-xl z-50 overflow-hidden"
            style="display: none;"
        >
            <div class="p-2 space-y-1">
                {{-- Kill Switch --}}
                <div class="relative">
                    <button
                        wire:click="toggleAiKillSwitch"
                        @click="confirm.kill = !confirm.kill"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm transition-colors
                            {{ $aiKillSwitch ? 'bg-red-500/20 text-red-400' : 'text-gray-300 hover:bg-gray-800 hover:text-red-400' }}"
                    >
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                            </svg>
                            <span>AI Kill Switch</span>
                        </div>
                        <span x-show="confirm.kill" class="text-xs text-red-400 animate-pulse">CONFIRM?</span>
                    </button>
                </div>

                {{-- Other crisis buttons (copilot, shadow, dnd, throttle, restart, cache) --}}
                <button wire:click="toggleCopilotForce" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-blue-400 transition-colors">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <span>Force Copilot</span>
                    </div>
                </button>

                <button wire:click="toggleShadowMode" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-purple-400 transition-colors">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <span>Shadow Mode (RLHF)</span>
                    </div>
                </button>

                <button wire:click="toggleDndMode" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-indigo-400 transition-colors">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        <span>Do-Not-Disturb</span>
                    </div>
                </button>

                <button wire:click="toggleEmergencyThrottle" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-amber-400 transition-colors">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span>Emergency Throttle</span>
                    </div>
                </button>

                <div class="border-t border-gray-700/30 my-1"></div>

                <button wire:click="restartHorizon" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-cyan-400 transition-colors">
                    <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Restart Horizon
                </button>

                <button wire:click="clearAppCache" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-amber-400 transition-colors">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    Clear App Cache
                </button>
            </div>
        </div>
    </div>

</div>
