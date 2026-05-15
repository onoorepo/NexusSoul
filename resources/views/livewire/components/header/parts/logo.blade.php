{{-- resources/views/livewire/components/header/parts/logo.blade.php --}}
{{-- Left column: Omni-Create trigger + Brand mark --}}

<div class="flex items-center gap-3 min-w-[44px]">

    {{-- Omni-Create Dropdown --}}
    <div class="relative" x-data="{ omniOpen: false }">
        <button
            type="button"
            @click="omniOpen = !omniOpen"
            @click.away="omniOpen = false"
            class="relative p-2 rounded-xl bg-gradient-to-br from-accent-purple to-accent-purple/60 hover:from-accent-purple/80 hover:to-accent-purple/40 transition-all duration-150 shadow-lg shadow-purple-500/25 group animate-pulse-ring"
            title="Omni-Create (Quick Actions)"
        >
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            {{-- inner glow pulse dot --}}
            <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-cyan-400 rounded-full animate-pulse-slow shadow-[0_0_6px_rgba(34,211,238,.8)] z-10"></span>
        </button>

        {{-- Dropdown Menu (spring scale) --}}
        <div
            x-show="omniOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
            class="absolute left-0 mt-2 w-60 rounded-xl bg-nexus-800 border border-accent-purple/30 shadow-2xl shadow-purple-500/20 backdrop-blur-xl z-50 overflow-hidden"
            style="display: none;"
        >
            <div class="p-1.5 space-y-0.5">
                @foreach([
                    ['icon' => 'user-plus',   'label' => 'Quick Add Contact',        'action' => 'triggerQuickAddContact',       'color' => 'blue'],
                    ['icon' => 'paper-plane', 'label' => 'Send Quick Message',       'action' => 'triggerQuickSendMessage',      'color' => 'green'],
                    ['icon' => 'bot',         'label' => 'Global AI Rule',           'action' => 'triggerQuickAddGlobalAiRule',  'color' => 'purple'],
                    ['icon' => 'cpu',         'label' => 'Spawn Agent Task',         'action' => 'triggerSpawnAgentTask',        'color' => 'amber'],
                    ['icon' => 'sticky-note', 'label' => 'Add Contact Note',         'action' => 'triggerQuickAddContactNote',   'color' => 'cyan'],
                    ['icon' => 'shield-check','label' => 'Gatekeeper Approval',       'action' => 'triggerDraftGatekeeperApproval','color' => 'red'],
                    ['icon' => 'calendar',    'label' => 'Schedule Message',         'action' => 'triggerQuickScheduleMessage',  'color' => 'indigo'],
                    ['icon' => 'bug',         'label' => 'Quick Log Error',          'action' => 'triggerQuickLogError',         'color' => 'orange'],
                    ['icon' => 'comments',    'label' => 'Quick AI Consult',         'action' => 'triggerQuickAIConsult',        'color' => 'pink'],
                ] as $item)
                    <button
                        type="button"
                        wire:loading.attr="disabled"
                        wire:click="{{ $item['action'] }}; omniOpen = false"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors disabled:opacity-50 group/btn animate-nav-in"
                    >
                        <div class="w-8 h-8 rounded-lg bg-{{ $item['color'] }}-500/15 border border-{{ $item['color'] }}-500/25 flex items-center justify-center group-hover/btn:bg-{{ $item['color'] }}-500/25 transition-colors">
                            @if($item['icon'] === 'user-plus')
                                <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                            @elseif($item['icon'] === 'paper-plane')
                                <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            @elseif($item['icon'] === 'bot')
                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            @elseif($item['icon'] === 'cpu')
                                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            @elseif($item['icon'] === 'sticky-note')
                                <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2h-2"></path></svg>
                            @elseif($item['icon'] === 'shield-check')
                                <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            @elseif($item['icon'] === 'calendar')
                                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            @elseif($item['icon'] === 'bug')
                                <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            @else
                                <svg class="w-4 h-4 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                            @endif
                        </div>
                        <span class="flex-1 text-nexus-300 group-hover/btn:text-white transition-colors">{{ $item['label'] }}</span>
                        <span class="text-nexus-500 text-[10px] font-mono">⌘{{ $loop->iteration }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Logo Brand --}}
    <a href="{{ route('home') }}" class="flex items-center gap-2 group flex-shrink-0">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-nexus-500 to-accent-purple flex items-center justify-center shadow-lg shadow-blue-500/20 group-hover:shadow-blue-500/40 transition-shadow duration-200">
            <span class="text-white font-bold text-sm">NS</span>
        </div>
        <span class="hidden sm:block text-lg font-semibold tracking-tight">
            <span class="text-white group-hover:text-nexus-300 transition-colors duration-200">Nexus</span>
            <span class="text-accent-purple group-hover:text-nexus-400 transition-colors duration-200">Soul</span>
        </span>
    </a>
</div>
                        <span class="flex-1 text-gray-300 group-hover/btn:text-white transition-colors">{{ $item['label'] }}</span>
                        <span class="text-gray-500 text-xs">⌘{{ $loop->iteration }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Logo Brand --}}
    <a href="{{ route('home') }}" class="flex items-center gap-2 group flex-shrink-0">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-600 to-purple-600 flex items-center justify-center shadow-lg group-hover:shadow-blue-500/30 transition-shadow">
            <span class="text-white font-bold text-sm">NS</span>
        </div>
        <span class="hidden sm:block text-lg font-semibold tracking-tight">
            <span class="text-white">Nexus</span>
            <span class="text-blue-500">Soul</span>
        </span>
    </a>
</div>
