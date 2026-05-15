{{-- resources/views/livewire/components/header/parts/navigation.blade.php --}}
{{-- Center column: Pill-style nav + spring-scaled dropdowns --}}

{{-- Desktop Pill Navigation (lg+) --}}
<nav class="hidden lg:flex items-center gap-1.5">

    {{-- Communications --}}
    <div class="relative" x-data="{ commOpen: false }">
        <button
            @click="commOpen = !commOpen"
            @click.away="commOpen = false"
            class="px-4 py-1.5 rounded-full text-sm font-medium transition-all duration-150 flex items-center gap-1.5 border
                {{ Request::is('contacts') || Request::is('tasks') || Request::is('nexus-web') || Request::is('nexus-live')
                    ? 'bg-blue-500/10 border-blue-500/30 text-blue-400 shadow-[0_0_12px_rgba(59,130,246,.2)]'
                    : 'text-nexus-400 border-nexus-700/50 hover:bg-nexus-700/50 hover:text-white hover:border-nexus-600/50' }}"
            :class="{ 'shadow-[0_0_12px_rgba(59,130,246,.25)]': commOpen }"
        >
            Communications
            <svg class="w-3 h-3 transition-transform duration-150" :class="{ 'rotate-180': commOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="commOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute left-1/2 -translate-x-1/2 mt-2 w-48 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            <div class="p-1">
                <a href="{{ route('contacts') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    Contacts
                </a>
                <a href="{{ route('tasks') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    Tasks
                </a>
                <a href="{{ route('nexus-web') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                    Nexus Web
                </a>
                <a href="{{ route('nexus-live') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                    Nexus Live
                </a>
            </div>
        </div>
    </div>

    {{-- Intelligence --}}
    <div class="relative" x-data="{ intelOpen: false }">
        <button
            @click="intelOpen = !intelOpen"
            @click.away="intelOpen = false"
            class="px-4 py-1.5 rounded-full text-sm font-medium transition-all duration-150 flex items-center gap-1.5 border
                {{ Request::is('memory') || Request::is('monitor') || Request::is('settings')
                    ? 'bg-amber-500/10 border-amber-500/30 text-amber-400 shadow-[0_0_12px_rgba(245,158,11,.2)]'
                    : 'text-nexus-400 border-nexus-700/50 hover:bg-nexus-700/50 hover:text-white hover:border-nexus-600/50' }}"
        >
            Intelligence
            <svg class="w-3 h-3 transition-transform duration-150" :class="{ 'rotate-180': intelOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="intelOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute left-1/2 -translate-x-1/2 mt-2 w-48 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            <div class="p-1">
                <a href="{{ route('memory') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    Memory Vectors
                </a>
                <a href="{{ route('monitor') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    System Monitor
                </a>
                <a href="{{ route('settings') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Settings
                </a>
            </div>
        </div>
    </div>

    {{-- Tools --}}
    <div class="relative" x-data="{ toolsOpen: false }">
        <button
            @click="toolsOpen = !toolsOpen"
            @click.away="toolsOpen = false"
            class="px-4 py-1.5 rounded-full text-sm font-medium transition-all duration-150 flex items-center gap-1.5 border
                {{ Request::is('tools') || Request::is('aihub')
                    ? 'bg-purple-500/10 border-purple-500/30 text-purple-400 shadow-[0_0_12px_rgba(139,92,246,.2)]'
                    : 'text-nexus-400 border-nexus-700/50 hover:bg-nexus-700/50 hover:text-white hover:border-nexus-600/50' }}"
        >
            Tools
            <svg class="w-3 h-3 transition-transform duration-150" :class="{ 'rotate-180': toolsOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="toolsOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute left-1/2 -translate-x-1/2 mt-2 w-48 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            <div class="p-1">
                <a href="{{ route('tools') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Tool Cabinet
                </a>
                <a href="{{ route('aihub') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-nexus-300 hover:bg-nexus-700/60 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    AI Hub Console
                </a>
            </div>
        </div>
    </div>
</nav>

{{-- Mobile hamburger (md+) --}}
<div class="md:hidden flex items-center flex-shrink-0">
    <button
        type="button"
        @click="open = !open"
        class="p-2 rounded-lg text-nexus-400 hover:text-white hover:bg-nexus-700/50 transition-all"
    >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="open">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="!open">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>
    </button>
</div>
        </div>
    </div>

    {{-- Intelligence --}}
    <div class="relative" x-data="{ intelOpen: false }">
        <button
            @click="intelOpen = !intelOpen"
            @click.away="intelOpen = false"
            class="px-3 py-2 rounded-lg text-sm font-medium transition-colors flex items-center gap-1
                {{ Request::is('memory') || Request::is('monitor') || Request::is('settings')
                    ? 'bg-blue-500/10 text-blue-400'
                    : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}"
        >
            Intelligence
            <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': intelOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="intelOpen"
            x-transition
            class="absolute left-0 mt-2 w-48 rounded-xl bg-[#0F172A] border border-gray-700/50 shadow-xl backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            <div class="p-1">
                <a href="{{ route('memory') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Memory Vectors
                </a>
                <a href="{{ route('monitor') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    System Monitor
                </a>
                <a href="{{ route('settings') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Settings
                </a>
            </div>
        </div>
    </div>

    {{-- Tools --}}
    <div class="relative" x-data="{ toolsOpen: false }">
        <button
            @click="toolsOpen = !toolsOpen"
            @click.away="toolsOpen = false"
            class="px-3 py-2 rounded-lg text-sm font-medium transition-colors flex items-center gap-1
                {{ Request::is('tools') || Request::is('aihub')
                    ? 'bg-blue-500/10 text-blue-400'
                    : 'text-gray-400 hover:text-white hover:bg-gray-800/50' }}"
        >
            Tools
            <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': toolsOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="toolsOpen"
            x-transition
            class="absolute left-0 mt-2 w-48 rounded-xl bg-[#0F172A] border border-gray-700/50 shadow-xl backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            <div class="p-1">
                <a href="{{ route('tools') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Tool Cabinet
                </a>
                <a href="{{ route('aihub') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 hover:text-white transition-colors">
                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    AI Hub Console
                </a>
            </div>
        </div>
    </div>
</nav>

{{-- Mobile navigation toggle (md+) --}}
<div class="md:hidden flex items-center">
    <button
        type="button"
        @click="open = !open"
        class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800/50 transition-colors"
    >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="open">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="!open">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>
    </button>
</div>
