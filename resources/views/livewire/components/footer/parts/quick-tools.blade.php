{{-- resources/views/livewire/components/footer/parts/quick-tools.blade.php --}}
{{-- Footer v3 – Col 3: Quick-tools pad. Drawer triggers, copy buttons, env chips. --}}

<div class="flex items-center gap-1.5 md:gap-2 flex-wrap justify-end">
@php use Illuminate\Support\Str; @endphp

    {{-- 16. Live Log Ticker --}}
    <div class="hidden xl:flex items-center max-w-[100px] truncate px-2 py-1 rounded bg-nexus-700/30 border border-nexus-700/40 group hover:bg-nexus-700/50 transition-colors"
         title="Latest log: {{ $lastLogEntry }}">
        <svg class="w-3 h-3 text-nexus-400 group-hover:text-nexus-200 flex-shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span class="ml-1 text-[9px] text-nexus-300 truncate font-mono" x-text="'{{ Str::limit($lastLogEntry, 22) }}'"></span>
    </div>

    {{-- 17. Terminal Drawer Toggle --}}
    <button
        @click="terminalOpen = true"
        class="p-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 hover:border-accent-cyan/50 hover:shadow-[0_0_10px_rgba(6,182,212,.2)] text-nexus-400 hover:text-accent-cyan transition-all"
        title="Open Artisan Terminal"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
    </button>

    {{-- 20. Failed Jobs Count --}}
    @if($failedJobsCount > 0)
        <a
            href="{{ route('horizon') }}"
            class="flex items-center gap-1.5 px-2 py-1 rounded-full bg-red-500/15 border border-red-500/30 text-accent-red hover:bg-red-500/25 transition-all shadow-[0_0_10px_rgba(239,68,68,.15)]"
            title="Failed Jobs: {{ $failedJobsCount }} – Click to open Horizon"
        >
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <span class="text-[9px] font-bold">{{ $failedJobsCount }}</span>
        </a>
    @endif

    <div class="w-px h-3 bg-nexus-700/30 hidden sm:block"></div>

    {{-- 36. Copy System IP --}}
    <button
        @click="copyToClipboard('{{ $systemIp }}')"
        class="p-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 hover:border-accent-green/40 hover:text-accent-green transition-all"
        title="Copy server IP: {{ $systemIp }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
        </svg>
    </button>

    {{-- 37. Copy Last AI Output --}}
    <button
        @click="copyToClipboard('{{ $lastAiOutput }}')"
        class="p-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 hover:border-blue-500/40 hover:text-blue-400 transition-all"
        title="Copy last AI response"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
    </button>

    {{-- 38. Copy Webhook URL --}}
    <button
        @click="copyToClipboard('{{ $webhookUrl }}')"
        class="p-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 hover:border-accent-purple/40 hover:text-accent-purple transition-all"
        title="Copy WAHA webhook URL"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
        </svg>
    </button>

    {{-- 39. Scratchpad Drawer Toggle --}}
    <button
        @click="scratchpadOpen = true"
        class="p-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 hover:border-accent-purple/40 hover:text-accent-purple transition-all relative"
        title="Open Scratchpad"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
        </svg>
        @if(Cache::get('scratchpad_content'))
            <span class="absolute -top-0.5 -right-0.5 w-2 h-2 bg-accent-purple rounded-full animate-pulse-slow"></span>
        @endif
    </button>

    <div class="w-px h-3 bg-nexus-700/30 hidden sm:block"></div>

    {{-- 32. Pomodoro Mini-Timer --}}
    <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full
        {{ $pomodoroActive ? 'bg-red-500/15 border border-red-500/30 text-accent-red' : 'bg-nexus-700/40 border border-nexus-600/30 text-nexus-400' }}"
         title="Pomodoro: {{ $pomodoroActive ? $pomodoroMinutes.'m '.$pomodoroSeconds.'s' : 'Not active' }}">
        <svg class="w-3 h-3 {{ $pomodoroActive ? 'text-accent-red animate-pulse-slow' : 'text-nexus-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <button @click="togglePomodoro()" class="text-[9px] font-mono {{ $pomodoroActive ? 'text-accent-red' : 'text-accent-green' }}">
            {{ $pomodoroActive ? sprintf('%02d:%02d', $pomodoroMinutes, $pomodoroSeconds) : 'Start' }}
        </button>
    </div>

    <div class="w-px h-3 bg-nexus-700/30 hidden md:block"></div>

    {{-- 33. Git Commit Status --}}
    <div class="hidden md:flex items-center gap-1 cursor-pointer"
         @click="refreshGitStatus()"
         title="Git: {{ $gitStatus }} (click to refresh)">
        <svg class="w-3 h-3 {{ $gitStatus === 'clean' ? 'text-accent-green' : 'text-accent-amber' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-3"></path>
        </svg>
        <span class="text-[9px] {{ $gitStatus === 'clean' ? 'text-accent-green' : 'text-accent-amber' }} font-mono">{{ $gitStatus }}</span>
    </div>

    {{-- 37. Global Audio Mute --}}
    <button
        @click="toggleGlobalAudio()"
        class="p-1.5 rounded-full {{ $globalAudioMuted ? 'bg-red-500/15 border border-red-500/30 text-accent-red' : 'bg-nexus-700/40 border border-nexus-600/30 text-nexus-400 hover:text-accent-red hover:border-red-500/40' }} transition-all"
        title="{{ $globalAudioMuted ? 'Unmute all sounds' : 'Mute all sounds' }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            @if($globalAudioMuted)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" clip-rule="evenodd"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"></path>
            @else
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"></path>
            @endif
        </svg>
    </button>

    <div class="w-px h-3 bg-nexus-700/30 hidden lg:block"></div>

    {{-- == ENVIRONMENT BADGES (Features 41-45) == --}}
    <div class="hidden lg:flex items-center gap-1" title="Environment: {{ $envBadges['App_Env'] ?? 'unknown' }}">
        @php
            $badges = [
                'App_Env' => ['color' => 'blue',    'value' => $envBadges['App_Env'] ?? 'local'],
                'Debug'   => ['color' => ($envBadges['Debug_Mode'] ?? 'OFF') === 'ON' ? 'red' : 'green', 'value' => ($envBadges['Debug_Mode'] ?? 'OFF')],
                'SSL'     => ['color' => ($envBadges['SSL_Age'] ?? '0d') === 'N/A' ? 'gray' : 'accent-green', 'value' => ($envBadges['SSL_Age'] ?? 'N/A')],
                'FW'      => ['color' => ($envBadges['Firewall_Status'] ?? '') === 'Active' ? 'accent-green' : 'accent-red', 'value' => $envBadges['Firewall_Status'] ?? '?'],
                'DB'      => ['color' => ($envBadges['DB_Lock_Status'] ?? '') === 'OK' ? 'accent-green' : 'accent-red', 'value' => $envBadges['DB_Lock_Status'] ?? '?'],
            ];
        @endphp

        @foreach($badges as $label => $badge)
            <span class="hidden md:inline-flex items-center px-1.5 py-0.5 rounded-lg text-[9px] font-mono
                bg-{{ $badge['color'] }}-500/10 border border-{{ $badge['color'] }}-500/30 text-{{ $badge['color'] }}-400"
                  title="{{ $label }}: {{ $badge['value'] }}">
                @if($label === 'App_Env') ENV @else {{ $label }} @endif:{{ $badge['value'] }}
            </span>
        @endforeach
    </div>

    {{-- == UI SHORTCUTS DROPDOWN == --}}
    <div class="relative" x-data="{ shortcutsOpen: false }">
        <button
            @click="shortcutsOpen = !shortcutsOpen"
            class="p-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30 hover:border-nexus-500/50 text-nexus-400 hover:text-white transition-all"
            title="UI Shortcuts"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <div
            x-show="shortcutsOpen"
            @click.away="shortcutsOpen = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute bottom-full right-0 mb-2 w-48 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-50 overflow-hidden p-2 space-y-1"
            style="display: none;"
        >
            @foreach([
                ['key' => 'sidebarCollapsed', 'label' => 'Sidebar Collapse', 'default' => false],
                ['key' => 'websocketConnected', 'label' => 'WS Reconnect', 'default' => true],
                ['key' => 'pollingRate', 'label' => 'Polling Rate', 'default' => '5s', 'options' => ['1s', '5s', '30s', '60s']],
                ['key' => 'sessionCountdown', 'label' => 'Session Timer', 'default' => 'active'],
                ['key' => 'uiGlowEnabled', 'label' => 'UI Glow Effects', 'default' => true],
            ] as $shortcut)
                @if(isset($shortcut['options']))
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-nexus-300">{{ $shortcut['label'] }}</span>
                        <select
                            wire:click.prevent
                            wire:model="shortcuts.{{ $shortcut['key'] }}"
                            class="bg-nexus-900 border border-nexus-700/50 rounded px-2 py-0.5 text-nexus-300 text-[10px] focus:border-accent-cyan outline-none"
                            title="Change {{ $shortcut['label'] }}"
                        >
                            @foreach($shortcut['options'] as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <button
                        type="button"
                        wire:click.prevent="toggleShortcut('{{ $shortcut['key'] }}')"
                        class="w-full flex items-center justify-between px-2 py-1.5 rounded text-xs transition-colors
                            {{ ($shortcuts[$shortcut['key']] ?? $shortcut['default'])
                                ? 'bg-accent-green/10 text-accent-green'
                                : 'bg-nexus-900/60 text-nexus-400 hover:text-white hover:bg-nexus-700/60' }}">
                        <span>{{ $shortcut['label'] }}</span>
                        <span class="text-[9px] opacity-60">{{ ($shortcuts[$shortcut['key']] ?? $shortcut['default']) ? 'ON' : 'OFF' }}</span>
                    </button>
                @endif
            @endforeach
        </div>
    </div>

</div>

{{-- Alpine store (preserved, kept in JS for consistency) --}}
<script>
    function quickToolsStore() {
        return {
            terminalOpen: false,
            scratchpadOpen: false,

            init() {
                window.addEventListener('open-terminal',   () => this.terminalOpen   = true);
                window.addEventListener('open-scratchpad', () => this.scratchpadOpen = true);
            },

            togglePomodoro()    { Livewire.emit('togglePomodoro'); },
            toggleGlobalAudio()  { Livewire.emit('toggleGlobalAudio'); },

            async copyToClipboard(text) {
                try {
                    await navigator.clipboard.writeText(text);
                    window.dispatchEvent(new CustomEvent('copied-to-clipboard', { detail: text }));
                    Livewire.emit('copied', text);
                } catch (err) { console.error('Copy failed:', err); }
            },

            refreshGitStatus() { Livewire.emit('refreshGitStatus'); },

            saveScratchpad()   { Livewire.emit('saveScratchpad', this.scratchpadContent); },
            clearScratchpad()  { Livewire.emit('clearScratchpad'); this.scratchpadContent = ''; },

            toggleShortcut(key){ Livewire.emit('toggleShortcut', key); }
        };
    }
</script>
