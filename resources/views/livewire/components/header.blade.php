{{-- resources/views/livewire/components/header.blade.php --}}
{{-- NexusSoul Command Center – Header v3.0 --}}
{{-- Glass Dock Header: translucent base, neon edges, sparkle animations --}}

<header
    x-data="{ open: false, scrolled: false }"
    @scroll.window="scrolled = window.scrollY > 80"
    {{ $attributes->merge([
        'class' => 'sticky top-0 z-50 h-16 border-b border-nexus-700/30 bg-nexus-900/75 backdrop-blur-xl transition-all duration-300'
            . ($attributes->get('class-compact') ?? '')
        ]) }}
>
    {{-- ========================================= --}}
    {{-- LAYOUT: 3-COLUMN GRID (Glass Dock) --}}
    {{-- ========================================= --}}
    <div class="container mx-auto px-4 md:px-6 h-full flex items-center justify-between gap-4">

        {{-- ── LEFT COLUMN: Omni + Logo ── --}}
        <div class="flex items-center gap-3 flex-shrink-0 min-w-0">
            @include('livewire.components.header.parts.logo')
        </div>

        {{-- ── CENTER COLUMN: Navigation Pills ── --}}
        <div class="hidden lg:flex items-center flex-1 justify-center min-w-0 overflow-x-auto scrollbar-hide">
            @include('livewire.components.header.parts.navigation')
        </div>

        {{-- ── RIGHT COLUMN: Telemetry + Controls + AI Monitoring ── --}}
        <div class="hidden lg:flex items-center gap-2 flex-1 justify-end min-w-0">
            @include('livewire.components.header.parts.telemetry')
            @include('livewire.components.header.parts.ai-monitoring')
            @include('livewire.components.header.parts.controls')
            @include('livewire.components.header.parts.user-menu')
        </div>

    </div>

    {{-- ========================================= --}}
    {{-- MOBILE NAVIGATION DRAWER (collapsed) --}}
    {{-- ========================================= --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="md:hidden absolute top-full left-0 right-0 mt-1 border-t border-nexus-700/40 bg-nexus-800/95 backdrop-blur-xl shadow-2xl overflow-hidden z-[60]"
        style="display: none;"
    >
        <div class="p-4 space-y-2">
            {{-- Quick Actions Row --}}
            <div class="grid grid-cols-4 gap-2">
                <a href="{{ route('contacts') }}" class="flex flex-col items-center p-2 rounded-lg bg-nexus-700/40 hover:bg-nexus-600/50 transition-colors text-xs text-nexus-300 hover:text-white">
                    <svg class="w-5 h-5 text-blue-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Contacts
                </a>
                <a href="{{ route('tasks') }}" class="flex flex-col items-center p-2 rounded-lg bg-nexus-700/40 hover:bg-nexus-600/50 transition-colors text-xs text-nexus-300 hover:text-white">
                    <svg class="w-5 h-5 text-green-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    Tasks
                </a>
                <a href="{{ route('nexus-web') }}" class="flex flex-col items-center p-2 rounded-lg bg-nexus-700/40 hover:bg-nexus-600/50 transition-colors text-xs text-nexus-300 hover:text-white">
                    <svg class="w-5 h-5 text-purple-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path>
                    </svg>
                    Nexus Web
                </a>
                <a href="{{ route('nexus-live') }}" class="flex flex-col items-center p-2 rounded-lg bg-nexus-700/40 hover:bg-nexus-600/50 transition-colors text-xs text-nexus-300 hover:text-white">
                    <svg class="w-5 h-5 text-cyan-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                    </svg>
                    Nexus Live
                </a>
            </div>

            {{-- Main Navigation Links --}}
            <div class="pt-2 border-t border-nexus-700/30 space-y-1">
                <div class="px-2 py-1 text-xs uppercase tracking-wider text-nexus-500 font-semibold">Intelligence</div>
                <a href="{{ route('memory') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/50 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Memory Vectors
                </a>
                <a href="{{ route('monitor') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/50 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    System Monitor
                </a>
                <a href="{{ route('settings') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/50 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Settings
                </a>

                <div class="px-2 py-1 text-xs uppercase tracking-wider text-nexus-500 font-semibold mt-2">Tools</div>
                <a href="{{ route('tools') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/50 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Tool Cabinet
                </a>
                <a href="{{ route('aihub') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/50 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    AI Hub Console
                </a>
            </div>
        </div>
    </div>

    {{-- ========================================= --}}
    {{-- SEARCH OVERLAY MODAL (⌘K) – glass pane --}}
    {{-- ========================================= --}}
    @if($searchOpen)
        <div
            class="fixed inset-0 z-[100] bg-black/70 backdrop-blur-md animate-fade-up"
            @click="$wire.closeSearch()"
        >
            <div
                class="absolute top-1/4 left-1/2 -translate-x-1/2 w-full max-w-2xl px-4"
                @click.stop
            >
                <div class="bg-nexus-900/95 border border-nexus-500/20 rounded-2xl shadow-2xl shadow-black/60 backdrop-blur-xl animate-fade-up overflow-hidden ring-1 ring-nexus-500/10">

                    {{-- Search Input --}}
                    <div class="flex items-center gap-3 px-4 py-3 border-b border-nexus-700/30 bg-nexus-800/40">
                        <svg class="w-5 h-5 text-nexus-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input
                            type="text"
                            x-model="$wire.searchQuery"
                            @keydown.down.prevent="$wire.selectNextResult()"
                            @keydown.up.prevent="$wire.selectPreviousResult()"
                            @keydown.enter.prevent="$wire.navigateToResult($wire.selectedResultIndex)"
                            @keydown.escape="$wire.closeSearch()"
                            class="flex-1 bg-transparent text-white placeholder-nexus-500 outline-none text-base"
                            placeholder="Search contacts, tasks, commands… ⌘K to close"
                            autofocus
                        >
                        <kbd class="hidden sm:inline-flex items-center gap-1 px-2 py-1 text-xs text-nexus-400 bg-nexus-800/60 rounded border border-nexus-700/40 font-mono">ESC</kbd>
                    </div>

                    {{-- Results List --}}
                    <div class="max-h-[50vh] overflow-y-auto p-2">
                        @empty($searchResults)
                            <div class="py-12 text-center">
                                <div class="w-16 h-16 rounded-full bg-nexus-700/30 border border-nexus-700/40 mx-auto mb-4 flex items-center justify-center">
                                    <svg class="w-8 h-8 text-nexus-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <p class="text-nexus-400 text-sm font-medium">No results found</p>
                                <p class="text-nexus-500 text-xs mt-1">Try @phone, #task-id, /command or plain text</p>
                            </div>
                        @else
                            <div class="space-y-0.5">
                                @foreach($searchResults as $index => $result)
                                    <button
                                        wire:click="navigateToResult({{ $index }})"
                                        wire:loading.attr="disabled"
                                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-left transition-all duration-150 animate-result-glide group
                                            {{ $selectedResultIndex === $index
                                                ? 'bg-nexus-500/15 border border-nexus-500/30 text-white shadow-[inset_0_0_12px_rgba(59,130,246,.1)]'
                                                : 'text-nexus-300 hover:bg-nexus-700/50 hover:text-white border border-transparent' }}"
                                        style="animation-delay: {{ $index * 30 }}ms"
                                    >
                                        {{-- Result Icon --}}
                                        <div class="w-8 h-8 rounded-lg bg-nexus-700/50 border border-nexus-700/40 flex items-center justify-center flex-shrink-0
                                            {{ $result['type'] === 'contact'       ? 'text-blue-400'       : '' }}
                                            {{ $result['type'] === 'task'           ? 'text-accent-green'   : '' }}
                                            {{ $result['type'] === 'quick-command'  ? 'text-accent-purple'  : '' }}
                                            {{ $result['type'] === 'memory-vector'  ? 'text-accent-amber'   : '' }}
                                            {{ $result['type'] === 'conversation'   ? 'text-accent-cyan'    : '' }}
                                            {{ $result['type'] === 'ai-model'       ? 'text-pink-400'       : '' }}
                                            {{ $result['type'] === 'ai-provider'    ? 'text-orange-400'     : '' }}">
                                            @if($result['type'] === 'contact')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                            @elseif($result['type'] === 'task')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                            @elseif($result['type'] === 'quick-command')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                            @elseif($result['type'] === 'memory-vector')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                            @elseif($result['type'] === 'conversation')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                                            @elseif($result['type'] === 'ai-model')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                            @elseif($result['type'] === 'ai-provider')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                            @endif
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-sm font-medium text-nexus-100 truncate">{{ $result['label'] }}</div>
                                            <div class="text-xs text-nexus-500 truncate">{{ $result['description'] }}</div>
                                        </div>
                                        @if($selectedResultIndex === $index)
                                            <div class="w-2 h-2 rounded-full bg-nexus-400 animate-pulse-slow"></div>
                                        @endif
                                        {{-- Loading ghost --}}
                                        <span wire:loading wire:target="navigateToResult({{ $index }})" class="w-4 h-4 block shimmer-skeleton rounded"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Footer bar --}}
                    <div class="flex items-center justify-between px-4 py-2 border-t border-nexus-700/30 bg-nexus-800/30 text-xs text-nexus-500">
                        <div class="flex items-center gap-3">
                            <span class="flex items-center gap-1"><kbd class="px-1.5 py-0.5 bg-nexus-700/50 rounded text-[10px] border border-nexus-600/30">↑↓</kbd> Nav</span>
                            <span class="flex items-center gap-1"><kbd class="px-1.5 py-0.5 bg-nexus-700/50 rounded text-[10px] border border-nexus-600/30">↵</kbd> Open</span>
                            <span class="flex items-center gap-1"><kbd class="px-1.5 py-0.5 bg-nexus-700/50 rounded text-[10px] border border-nexus-600/30">ESC</kbd> Close</span>
                        </div>
                        <div>{{ count($searchResults) }} result{{ count($searchResults) === 1 ? '' : 's' }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================= --}}
    {{-- REAL-TIME ECHO LISTENERS (embedded) --}}
    {{-- ========================================= --}}
    <script>
        document.addEventListener('livewire:load', function () {
            // Subscribe to global system channel for AI key rotation events
            if (window.Echo) {
                Echo.channel('system')
                    .listen('.AiKeyRotated', () => {
                        window.dispatchEvent(new CustomEvent('refresh-ai-monitoring'));
                        Livewire.emit('refreshAiMonitoring');
                    })
                    .listen('.UnreadMessageCountUpdated', () => {
                        window.dispatchEvent(new CustomEvent('refresh-unread-count'));
                        Livewire.emit('refreshUnreadCount');
                    })
                    .listen('.AutoPilotCountUpdated', () => {
                        window.dispatchEvent(new CustomEvent('refresh-auto-pilot-count'));
                        Livewire.emit('refreshAutoPilotCount');
                    });
            }

            // Periodic token burn refresh (every 30 seconds)
            setInterval(() => {
                @if($telemetryEnabled)
                    Livewire.emit('refreshTokenBurn');
                @endif
            }, 30000);
        });
    </script>

</header>
