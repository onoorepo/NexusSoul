{{-- resources/views/livewire/components/header/parts/user-menu.blade.php --}}
{{-- Header v3 – user profile: cyan→emerald gradient, spring dropdown --}}

<div class="relative" x-data="{ userOpen: false }">
    <button
        @click="userOpen = !userOpen"
        class="flex items-center gap-2 p-1 rounded-full hover:bg-nexus-700/60 transition-all border border-transparent hover:border-accent-cyan/30 shadow-[0_0_8px_rgba(6,182,212,.1)] hover:shadow-[0_0_16px_rgba(6,182,212,.25)]"
    >
        <div class="w-7 h-7 rounded-full bg-gradient-to-br from-accent-cyan to-accent-green flex items-center justify-center text-xs font-bold text-white ring-2 ring-nexus-900">
            {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
        </div>
        <svg class="w-4 h-4 text-nexus-400 transition-transform" :class="{ 'rotate-180': userOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>

    <div
        x-show="userOpen"
        @click.away="userOpen = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        class="absolute right-0 mt-2 w-56 rounded-xl bg-nexus-800 border border-accent-cyan/20 shadow-xl shadow-black/40 backdrop-blur-xl z-50 overflow-hidden"
        style="display: none;"
    >
        <div class="p-2 space-y-0.5">
            @foreach($this->getUserMenuItems() as $item)
                <button
                    type="button"
                    wire:click="{{ $item['action'] }}()"
                    class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors
                        {{ isset($item['danger']) && $item['danger']
                            ? 'text-accent-red hover:bg-red-500/10'
                            : 'text-nexus-300 hover:bg-nexus-700/60 hover:text-white' }}">
                    @if($item['icon'] === 'info')
                        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    @elseif($item['icon'] === 'heart')
                        <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    @elseif($item['icon'] === 'shield')
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    @elseif($item['icon'] === 'logout')
                        <svg class="w-4 h-4 text-accent-red" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    @endif
                    <span>{{ $item['label'] }}</span>
                </button>
            @endforeach
        </div>
        <div class="border-t border-nexus-700/40 p-2">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-accent-red hover:bg-red-500/10 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    Logout
                </button>
            </form>
        </div>
    </div>
</div>
        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>

    <div
        x-show="userOpen"
        @click.away="userOpen = false"
        x-transition
        class="absolute right-0 mt-2 w-56 rounded-xl bg-[#0F172A] border border-gray-700/50 shadow-2xl backdrop-blur-xl z-50 overflow-hidden"
        style="display: none;"
    >
        <div class="p-2 space-y-1">
            @foreach($this->getUserMenuItems() as $item)
                <button
                    type="button"
                    wire:click="{{ $item['action'] }}()"
                    class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors
                        {{ isset($item['danger']) && $item['danger']
                            ? 'text-red-400 hover:bg-red-500/10'
                            : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}"
                >
                    @if($item['icon'] === 'info')
                        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    @elseif($item['icon'] === 'heart')
                        <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                        </svg>
                    @elseif($item['icon'] === 'shield')
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    @elseif($item['icon'] === 'logout')
                        <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                    @endif
                    <span>{{ $item['label'] }}</span>
                </button>
            @endforeach
        </div>
        <div class="border-t border-gray-700/50 p-2">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-red-400 hover:bg-red-500/10 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    Logout
                </button>
            </form>
        </div>
    </div>
</div>
