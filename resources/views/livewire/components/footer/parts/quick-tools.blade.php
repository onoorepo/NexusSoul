{{-- resources/views/livewire/components/footer/parts/_quick-tools.blade.php --}}
@php use Illuminate\Support\Str; @endphp
{{-- COLUMN 3: Quick Actions, Drawers, Shortcuts & Environment Badges --}}
{{-- Pomodoro, Copy buttons, Git status, Scratchpad, Terminal, Log ticker, Env indicators, UI toggles --}}

<div class="flex items-center gap-2 md:gap-4 flex-wrap justify-end">

    {{-- == LOGS & DRAWERS FIRST (small) == --}}

    {{-- 16. Live Log Ticker --}}
    <div class="hidden xl:flex items-center max-w-[120px] truncate" title="Latest log: {{ $lastLogEntry }}">
        <svg class="w-3 h-3 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span class="ml-1 text-[10px] text-gray-300 truncate font-mono" x-text="'{{ Str::limit($lastLogEntry, 25) }}'"></span>
    </div>

    {{-- 17. Quick Terminal Drawer Toggle --}}
    <button
        @click="terminalOpen = true"
        class="p-1.5 rounded bg-gray-800/50 border border-gray-700/30 hover:border-cyan-500/30 text-gray-400 hover:text-cyan-400 transition-colors"
        title="Open Artisan Terminal"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
    </button>

    {{-- 20. Failed Jobs Count (badge) --}}
    @if($failedJobsCount > 0)
        <a
            href="{{ route('horizon') }}"
            class="flex items-center gap-1.5 px-2 py-1 rounded bg-red-500/20 border border-red-500/30 text-red-400 hover:bg-red-500/30 transition-colors"
            title="Failed Jobs: {{ $failedJobsCount }} – Click to open Horizon"
        >
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <span class="text-[10px] font-bold">{{ $failedJobsCount }}</span>
        </a>
    @endif

    <div class="w-px h-5 bg-gray-700/30 hidden md:block"></div>

    {{-- == FINOPS & COPY BUTTONS == --}}

    {{-- 36. Copy System IP --}}
    <button
        @click="copyToClipboard('{{ $systemIp }}')"
        class="p-1.5 rounded bg-gray-800/50 border border-gray-700/30 hover:border-green-500/30 text-gray-400 hover:text-green-400 transition-colors"
        title="Copy server IP: {{ $systemIp }}"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
        </svg>
    </button>

    {{-- 37. Copy Last AI Output --}}
    <button
        @click="copyToClipboard('{{ $lastAiOutput }}')"
        class="p-1.5 rounded bg-gray-800/50 border border-gray-700/30 hover:border-blue-500/30 text-gray-400 hover:text-blue-400 transition-colors"
        title="Copy last AI response"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path>
        </svg>
    </button>

    {{-- 38. Copy Webhook URL --}}
    <button
        @click="copyToClipboard('{{ $webhookUrl }}')"
        class="p-1.5 rounded bg-gray-800/50 border border-gray-700/30 hover:border-purple-500/30 text-gray-400 hover:text-purple-400 transition-colors"
        title="Copy WAHA webhook URL"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
        </svg>
    </button>

    {{-- 39. Scratchpad Drawer Toggle --}}
    <button
        @click="scratchpadOpen = true"
        class="p-1.5 rounded bg-gray-800/50 border border-gray-700/30 hover:border-purple-500/30 text-gray-400 hover:text-purple-400 transition-colors relative"
        title="Open Scratchpad"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
        </svg>
        @if(Cache::get('scratchpad_content'))
            <span class="absolute -top-1 -right-1 w-2 h-2 bg-purple-500 rounded-full"></span>
        @endif
    </button>

    {{-- 32. Pomodoro Mini-Timer --}}
    <div class="flex items-center gap-1.5 px-2 py-1 rounded bg-gray-800/50 border border-gray-700/30"
         title="Pomodoro: {{ $pomodoroActive ? $pomodoroMinutes.'m '.$pomodoroSeconds.'s' : 'Not active' }}"
    >
        <svg class="w-3 h-3 {{ $pomodoroActive ? 'text-red-400' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <button @click="togglePomodoro()" class="text-[10px] font-mono {{ $pomodoroActive ? 'text-red-300' : 'text-green-300' }}">
            {{ $pomodoroActive ? sprintf('%02d:%02d', $pomodoroMinutes, $pomodoroSeconds) : 'Start' }}
        </button>
    </div>

    <div class="w-px h-5 bg-gray-700/30 hidden md:block"></div>

    {{-- == GIT & AUDIO == --}}

    {{-- 33. Git Commit Status --}}
    <div class="hidden md:flex items-center gap-1.5 cursor-pointer" @click="refreshGitStatus()" title="Git: {{ $gitStatus }} (click to refresh)">
        <svg class="w-3 h-3 {{ $gitStatus === 'clean' ? 'text-green-400' : 'text-amber-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-3"></path>
        </svg>
        <span class="text-[10px] {{ $gitStatus === 'clean' ? 'text-green-300' : 'text-amber-300' }} font-mono">{{ $gitStatus }}</span>
    </div>

    {{-- 37. Global Audio Mute --}}
    <button
        @click="toggleGlobalAudio()"
        class="p-1.5 rounded {{ $globalAudioMuted ? 'bg-red-500/20 border border-red-500/30 text-red-400' : 'bg-gray-800/50 border border-gray-700/30 text-gray-400 hover:text-red-400 hover:border-red-500/30' }} transition-colors"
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

    <div class="w-px h-5 bg-gray-700/30 hidden lg:block"></div>

    {{-- == ENVIRONMENT BADGES (Features 41-45) == --}}
    <div class="hidden xl:flex items-center gap-1" title="Environment: {{ $envBadges['App_Env'] ?? 'unknown' }}">
        @php
            $badges = [
                'App_Env' => ['color' => 'blue', 'value' => $envBadges['App_Env'] ?? 'local'],
                'Debug' => ['color' => ($envBadges['Debug_Mode'] ?? 'OFF') === 'ON' ? 'red' : 'green', 'value' => ($envBadges['Debug_Mode'] ?? 'OFF')],
                'SSL' => ['color' => ($envBadges['SSL_Age'] ?? '0d') === 'N/A' ? 'gray' : 'emerald', 'value' => ($envBadges['SSL_Age'] ?? 'N/A')],
                'FW' => ['color' => ($envBadges['Firewall_Status'] ?? '') === 'Active' ? 'green' : 'red', 'value' => ($envBadges['Firewall_Status'] ?? '?')],
                'DB' => ['color' => ($envBadges['DB_Lock_Status'] ?? '') === 'OK' ? 'green' : 'red', 'value' => ($envBadges['DB_Lock_Status'] ?? '?')],
            ];
        @endphp

        @foreach($badges as $label => $badge)
            <span class="hidden md:inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-mono
                bg-{{ $badge['color'] }}-500/10 border border-{{ $badge['color'] }}-500/30 text-{{ $badge['color'] }}-400"
                  title="{{ $label }}: {{ $badge['value'] }}">
                {{ $label === 'App_Env' ? 'ENV' : $label }}:{{ $badge['value'] }}
            </span>
        @endforeach
    </div>

    {{-- == UI SHORTCUTS (Features 46-50) == --}}
    <div class="relative" x-data="{ shortcutsOpen: false }">
        <button
            @click="shortcutsOpen = !shortcutsOpen"
            class="p-1.5 rounded bg-gray-800/50 border border-gray-700/30 hover:border-gray-600/50 text-gray-400 hover:text-white transition-colors"
            title="UI Shortcuts"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <div
            x-show="shortcutsOpen"
            @click.away="shortcutsOpen = false"
            x-transition
            class="absolute bottom-full right-0 mb-2 w-48 rounded-xl bg-[#0F172A] border border-gray-700/50 shadow-xl backdrop-blur-xl z-50 overflow-hidden p-2 space-y-1"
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
                        <span class="text-gray-300">{{ $shortcut['label'] }}</span>
                        <select
                            wire:click.prevent
                            wire:model="shortcuts.{{ $shortcut['key'] }}"
                            class="bg-gray-800 border border-gray-700 rounded px-2 py-0.5 text-gray-300 text-[10px] focus:border-cyan-500 outline-none"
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
                        class="w-full flex items-center justify-between px-2 py-1.5 rounded text-xs
                            {{ $shortcuts[$shortcut['key']] ?? $shortcut['default']
                                ? 'bg-green-500/10 text-green-400'
                                : 'bg-gray-800 text-gray-400 hover:text-white' }}"
                    >
                        <span>{{ $shortcut['label'] }}</span>
                        <span class="text-[9px] opacity-60">{{ ($shortcuts[$shortcut['key']] ?? $shortcut['default']) ? 'ON' : 'OFF' }}</span>
                    </button>
                @endif
            @endforeach
        </div>
    </div>

</div>

{{-- Alpine store for quick tools --}}
<script>
    function quickToolsStore() {
        return {
            terminalOpen: false,
            scratchpadOpen: false,

            init() {
                // Bind to Livewire events from parent footer component
                window.addEventListener('open-terminal', () => this.terminalOpen = true);
                window.addEventListener('open-scratchpad', () => this.scratchpadOpen = true);
            },

            togglePomodoro() {
                Livewire.emit('togglePomodoro');
            },

            toggleGlobalAudio() {
                Livewire.emit('toggleGlobalAudio');
            },

            async copyToClipboard(text) {
                try {
                    await navigator.clipboard.writeText(text);
                    window.dispatchEvent(new CustomEvent('copied-to-clipboard', { detail: text }));
                    Livewire.emit('copied', text);
                } catch (err) {
                    console.error('Copy failed:', err);
                }
            },

            refreshGitStatus() {
                Livewire.emit('refreshGitStatus');
            },

            saveScratchpad() {
                Livewire.emit('saveScratchpad', this.scratchpadContent);
            },

            clearScratchpad() {
                Livewire.emit('clearScratchpad');
                this.scratchpadContent = '';
            },

            toggleShortcut(key) {
                Livewire.emit('toggleShortcut', key);
            }
        }
    }
</script>
