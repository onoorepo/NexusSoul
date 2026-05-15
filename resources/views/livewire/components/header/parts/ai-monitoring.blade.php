{{-- resources/views/livewire/components/header/parts/ai-monitoring.blade.php --}}
{{-- Header v3 – AI monitoring: pill badges + glass card --}}

<div
    class="hidden lg:flex items-center gap-2 flex-wrap"
    x-data="{
        getKeyColorClass(status) {
            switch(status) {
                case 'active': return 'bg-accent-green';
                case 'exhausted': return 'bg-accent-amber';
                case 'none': return 'bg-accent-red';
                default: return 'bg-nexus-400';
            }
        }
    }"
>

    {{-- Token Burn Counter (amber pill) --}}
    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-900/30 border border-amber-500/20"
         title="Daily Token Burn: {{ number_format($dailyTokenBurn) }}">
        <svg class="w-4 h-4 text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
        <div class="flex flex-col leading-tight">
            <span class="text-[9px] text-amber-500/60 uppercase tracking-wider">Burn</span>
            <span class="text-xs font-mono text-amber-300">{{ number_format($dailyTokenBurn) }}</span>
        </div>
    </div>

    {{-- Active Provider Label --}}
    <div class="hidden md:flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30"
         title="Active Provider: {{ $currentProvider }}">
        <span class="text-[9px] text-nexus-400 uppercase tracking-wider">Pvd</span>
        <span class="text-xs font-mono text-cyan-300 capitalize">{{ Str::limit($currentProvider, 10) }}</span>
    </div>

    {{-- Active Key Status (dot badge) --}}
    <div class="hidden md:flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/30"
         title="Active Key Status: {{ $activeKeyStatus }}">
        <span class="w-2 h-2 rounded-full {{ $this->getKeyColorClass($activeKeyStatus) }} animate-pulse-slow"></span>
        <span class="text-xs font-mono text-nexus-300">{{ ucfirst($activeKeyStatus) }}</span>
    </div>

    {{-- Circuit Breaker Health (compact chips) --}}
    <div class="hidden lg:flex items-center gap-1 flex-wrap" title="Circuit Breaker States">
        <template x-for="[key, state] in Object.entries($wire.circuitBreakerStates)" :key="key">
            <div class="flex items-center gap-1 px-1.5 py-0.5 rounded bg-nexus-700/30 border border-nexus-700/40">
                <span class="w-1.5 h-1.5 rounded-full animate-pulse-slow" :class="{
                    'bg-accent-green': state === 'closed',
                    'bg-accent-red':   state === 'open',
                    'bg-accent-amber': state === 'half-open'
                }"></span>
                <span class="text-[9px] font-mono text-nexus-300" x-text="key.length > 8 ? key.substr(0,6)+'..' : key"></span>
            </div>
        </template>
    </div>

    {{-- Vertical divider --}}
    <div class="w-px h-5 bg-nexus-600/30 hidden md:block"></div>

    {{-- Global Search Trigger --}}
    <button
        wire:click="openSearch"
        class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/40 text-xs font-mono text-nexus-300 hover:text-white hover:border-nexus-500/50 hover:shadow-[0_0_12px_rgba(59,130,246,.2)] transition-all"
        title="Global Search (⌘K)"
    >
        <svg class="w-3.5 h-3.5 text-blue-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
        </svg>
        <span class="hidden sm:inline">Search</span>
        <kbd class="hidden md:inline-flex items-center gap-0.5 px-1 py-0.5 text-[9px] text-nexus-400 bg-nexus-800/60 rounded border border-nexus-600/40 font-mono">⌘K</kbd>
    </button>

    {{-- Fallback Chain Selector --}}
    <div class="relative hidden lg:block" x-data="{ open: false }">
        <button
            @click="open = !open"
            class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/40 text-xs font-medium text-nexus-300 hover:text-white hover:border-nexus-500/50 transition-all"
        >
            <svg class="w-3 h-3 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
            <span>{{ ucfirst($currentFallbackChain) }}</span>
            <svg class="w-2.5 h-2.5 text-nexus-500 transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </button>

        <div
            x-show="open"
            @click.away="open = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute right-0 mt-2 w-36 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            @foreach($availableFallbackChains as $chain)
                <button
                    type="button"
                    wire:click="switchFallbackChain('{{ $chain }}')"
                    class="w-full px-3 py-2 text-left text-xs transition-colors
                        {{ $currentFallbackChain === $chain ? 'bg-purple-500/15 text-purple-300 border-l-2 border-purple-500' : 'text-nexus-300 hover:bg-nexus-700/60 hover:text-white' }}"
                >
                    {{ ucfirst($chain) }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Model Switcher (2xl+) --}}
    <div class="relative hidden 2xl:block" x-data="{ open: false }">
        <button
            @click="open = !open"
            class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-gradient-to-r from-accent-purple/15 to-nexus-500/15 border border-purple-500/30 hover:border-purple-400/50 text-xs font-medium text-nexus-300 hover:text-white transition-all shadow-[0_0_12px_rgba(139,92,246,.15)]"
        >
            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse-slow"></span>
            <span>{{ Str::limit($currentModel, 18) }}</span>
            <svg class="w-2.5 h-2.5 text-nexus-400 transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </button>

        <div
            x-show="open"
            @click.away="open = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute right-0 mt-2 w-56 rounded-xl bg-nexus-800 border border-nexus-700/50 shadow-xl shadow-black/40 backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            @foreach($availableModels as $model)
                <button
                    type="button"
                    wire:click="switchModel('{{ $model['id'] }}')"
                    class="w-full px-3 py-2 text-left text-xs transition-colors flex items-center gap-2
                        {{ $currentModel === $model['id'] ? 'bg-blue-500/15 text-blue-300 border-l-2 border-blue-500' : 'text-nexus-300 hover:bg-nexus-700/60 hover:text-white' }}"
                >
                    <div class="w-6 h-6 rounded bg-{{ $model['provider_slug'] }}-500/20 border border-{{ $model['provider_slug'] }}-500/30 flex items-center justify-center">
                        <span class="text-[9px] font-mono text-{{ $model['provider_slug'] }}-400">{{ strtoupper(substr($model['provider_slug'], 0, 2)) }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="font-medium truncate">{{ $model['displayName'] }}</div>
                        <div class="text-[10px] text-nexus-500 truncate">{{ $model['provider'] }}</div>
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Persona Indicator (3xl+) --}}
    <div class="relative hidden 3xl:block" x-data="{ open: false }">
        <button
            @click="open = !open"
            class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-nexus-700/40 border border-nexus-600/40 text-xs font-semibold text-nexus-300 hover:text-white hover:border-accent-green/40 transition-all"
        >
            <svg class="w-3.5 h-3.5 text-accent-green" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            <span>{{ $currentPersona }}</span>
            <svg class="w-2.5 h-2.5 text-nexus-400 transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </button>

        <div
            x-show="open"
            @click.away="open = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            class="absolute right-0 mt-2 w-48 rounded-xl bg-nexus-800 border border-accent-green/30 shadow-xl shadow-black/40 backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            @foreach($availablePersonas as $key => $label)
                <button
                    type="button"
                    wire:click="switchPersona('{{ $key }}')"
                    class="w-full px-3 py-2 text-left text-xs transition-colors
                        {{ $currentPersona === $key ? 'bg-accent-green/10 text-accent-green border-l-2 border-accent-green' : 'text-nexus-300 hover:bg-nexus-700/60 hover:text-white' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Force Rotation Button --}}
    <div class="hidden lg:flex items-center">
        <button
            wire:click="forceKeyRotation"
            wire:loading.attr="disabled"
            :disabled="$isRotating"
            class="px-3 py-1.5 rounded-full text-xs font-semibold bg-gradient-to-r from-red-900/40 to-amber-900/40 border border-red-500/30 hover:border-red-400 shadow-[0_0_15px_rgba(239,68,68,.3)] transition-all hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2 text-red-300"
        >
            <svg x-bind:class="{ 'animate-spin': $isRotating }" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            <span x-text="$isRotating ? 'Rotating…' : 'Force Rotation'"></span>
        </button>
    </div>
</div>
    </div>

    {{-- Active Provider Indicator --}}
    <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-900/60 border border-gray-700" title="Active Provider: {{ $currentProvider }}">
        <span class="text-xs text-gray-500 uppercase tracking-wide">Provider</span>
        <span class="text-sm font-mono text-cyan-300 capitalize">{{ $currentProvider }}</span>
    </div>

    {{-- Active Key Indicator (colored dot) --}}
    <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-900/60 border border-gray-700" title="Active Key Status: {{ $activeKeyStatus }}">
        @php $colorClass = $this->getKeyColorClass($activeKeyStatus); @endphp
        <span class="w-2 h-2 rounded-full {{ $colorClass }}"></span>
        <span class="text-sm font-mono text-{{ $colorClass }}-300">{{ $activeKeyStatus }}</span>
    </div>

    {{-- Circuit Breaker Health Pulse --}}
    <div class="hidden lg:flex items-center gap-1 flex-wrap" title="Circuit Breaker States: Circuit breakers active across providers">
        <template x-for="[key, state] in Object.entries($wire.circuitBreakerStates)" :key="key">
            <div class="flex items-center gap-1 px-2 py-1 rounded bg-gray-800/50 border" :class="{
                'border-green-500/30': state === 'closed',
                'border-red-500/30': state === 'open',
                'border-amber-500/30': state === 'half-open'
            }">
                <span class="w-1.5 h-1.5 rounded-full animate-pulse" :class="{
                    'bg-green-400': state === 'closed',
                    'bg-red-500': state === 'open',
                    'bg-amber-400': state === 'half-open'
                }"></span>
                <span class="text-[10px] font-mono" :class="{
                    'text-green-400': state === 'closed',
                    'text-red-400': state === 'open',
                    'text-amber-400': state === 'half-open'
                }" x-text="key.length > 8 ? key.substr(0,6)+'..' : key"></span>
            </div>
        </template>
    </div>

    {{-- Global Search Trigger --}}
    <div class="flex items-center">
        <button
            wire:click="openSearch"
            class="px-3 py-1.5 rounded-lg text-sm font-mono text-gray-300 hover:text-white bg-gray-800/50 border border-gray-700 hover:border-blue-500/30 transition-all hover:shadow-[0_0_10px_rgba(59,130,246,0.5)] flex items-center gap-2"
            title="Global Search (⌘K)"
        >
            <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
            <span class="hidden sm:inline">Search...</span>
            <kbd class="hidden md:inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] text-gray-500 bg-gray-700 rounded border border-gray-600 font-mono">⌘K</kbd>
        </button>
    </div>

    {{-- Fallback Chain Selector --}}
    <div class="relative hidden lg:block" x-data="{ open: false }">
        <button
            @click="open = !open"
            class="px-3 py-1.5 rounded-lg text-sm font-medium text-gray-300 hover:text-white bg-gray-800/50 border border-gray-700 hover:border-purple-500/30 transition-colors flex items-center gap-2"
        >
            <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
            <span>{{ ucfirst($currentFallbackChain) }}</span>
            <svg class="w-3 h-3 text-gray-500 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="open"
            @click.away="open = false"
            x-transition
            class="absolute right-0 mt-2 w-40 rounded-xl bg-[#0F172A] border border-gray-700/50 shadow-xl backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            @foreach($availableFallbackChains as $chain)
                <button
                    type="button"
                    wire:click="switchFallbackChain('{{ $chain }}')"
                    class="w-full px-3 py-2 text-left text-sm transition-colors
                        {{ $currentFallbackChain === $chain ? 'bg-purple-500/20 text-purple-300 border-l-2 border-purple-500' : 'text-gray-400 hover:bg-gray-800 hover:text-gray-200' }}"
                >
                    {{ ucfirst($chain) }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Model Switcher Dropdown --}}
    <div class="relative hidden 2xl:block" x-data="{ open: false }">
        <button
            @click="open = !open"
            class="px-3 py-1.5 rounded-lg text-sm font-medium text-gray-300 hover:text-white bg-gradient-to-r from-blue-900/40 to-cyan-900/40 border border-blue-500/30 hover:border-blue-400/50 shadow-[0_0_10px_rgba(59,130,246,0.3)] transition-all flex items-center gap-2"
        >
            <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></span>
            <span>{{ $currentModel }}</span>
            <svg class="w-3 h-3 text-gray-500 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="open"
            @click.away="open = false"
            x-transition
            class="absolute right-0 mt-2 w-56 rounded-xl bg-[#0F172A] border border-gray-700/50 shadow-xl backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            @foreach($availableModels as $model)
                <button
                    type="button"
                    wire:click="switchModel('{{ $model['id'] }}')"
                    class="w-full px-3 py-2 text-left text-sm transition-colors flex items-center gap-3
                        {{ $currentModel === $model['id'] ? 'bg-blue-500/20 text-blue-300 border-l-2 border-blue-500' : 'text-gray-400 hover:bg-gray-800 hover:text-gray-200' }}"
                >
                    <div class="w-8 h-8 rounded bg-{{ $model['provider_slug'] }}-500/20 flex items-center justify-center">
                        <span class="text-[10px] font-mono text-{{ $model['provider_slug'] }}-400">{{ strtoupper(substr($model['provider_slug'], 0, 2)) }}</span>
                    </div>
                    <div>
                        <div class="font-medium">{{ $model['displayName'] }}</div>
                        <div class="text-xs text-gray-500">{{ $model['provider'] }}</div>
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Persona Indicator Dropdown --}}
    <div class="relative hidden 3xl:block" x-data="{ open: false }">
        <button
            @click="open = !open"
            class="px-3 py-1.5 rounded-lg text-sm font-semibold bg-gray-900/60 border border-gray-700 text-gray-300 hover:text-white hover:border-emerald-500/30 transition-colors flex items-center gap-2"
        >
            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            <span>{{ $currentPersona }}</span>
            <svg class="w-3 h-3 text-gray-500 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <div
            x-show="open"
            @click.away="open = false"
            x-transition
            class="absolute right-0 mt-2 w-48 rounded-xl bg-[#0F172A] border border-gray-700/50 shadow-xl backdrop-blur-xl z-40 overflow-hidden"
            style="display: none;"
        >
            @foreach($availablePersonas as $key => $label)
                <button
                    type="button"
                    wire:click="switchPersona('{{ $key }}')"
                    class="w-full px-3 py-2 text-left text-sm transition-colors
                        {{ $currentPersona === $key ? 'bg-emerald-500/20 text-emerald-300 border-l-2 border-emerald-500' : 'text-gray-400 hover:bg-gray-800 hover:text-gray-200' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Force Rotation Button --}}
    <div class="hidden lg:flex items-center">
        <button
            wire:click="forceKeyRotation"
            wire:loading.attr="disabled"
            :disabled="$isRotating"
            class="px-3 py-1.5 rounded-lg text-sm font-semibold bg-gradient-to-r from-red-900/40 to-amber-900/40 border border-red-500/30 hover:border-red-400 shadow-[0_0_15px_rgba(239,68,68,0.4)] transition-all hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2 text-red-300"
        >
            <svg x-bind:class="{ 'animate-spin': $isRotating }" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            <span x-text="$isRotating ? 'Rotating...' : 'Force Rotation'"></span>
        </button>
    </div>

</div>
