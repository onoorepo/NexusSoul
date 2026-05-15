{{-- resources/views/livewire/components/footer.blade.php --}}
{{-- NexusSoul Command Center – Footer v3.0 --}}
{{-- Holistic Operations Deck: translucent glass base, cyan edge glow, pill metrics --}}

<footer
    x-data="footerTelemetryStore()"
    class="fixed bottom-0 left-0 right-0 z-40 h-12 bg-nexus-900/85 backdrop-blur-2xl border-t border-accent-cyan/20 shadow-[0_-2px_30px_rgba(6,182,212,.12)]"
>
    {{-- Mini Loader Strip (Jenkins-style) --}}
    <div class="absolute -top-0.5 left-0 right-0 h-0.5 bg-nexus-800 overflow-hidden z-50"
         :class="footerLoader.getProgressClasses()"
         :style="`background:${footerLoader.getProgressGradient()};transform:translateX(-${100-footerLoader.percent}%);width:${footerLoader.percent}%`"></div>

    <div class="container mx-auto px-2 md:px-4 h-full flex items-center justify-between text-[10px] font-mono tracking-tight">

        {{-- ===== COLUMN 1: SERVER & NETWORK METRICS (Left) ===== --}}
        <div class="flex items-center gap-2 md:gap-3 flex-1 min-w-0 border-r border-nexus-700/30 pr-2 md:pr-3">
            @include('livewire.components.footer.parts.server-stats')
        </div>

        {{-- ===== COLUMN 2: AI HUB & FINOPS (Center, md+) ===== --}}
        <div class="hidden md:flex items-center gap-2 md:gap-3 flex-1 min-w-0 border-r border-nexus-700/30 px-2 md:px-3 justify-center">
            @include('livewire.components.footer.parts.ai-hub-stats')
        </div>

        {{-- ===== COLUMN 3: QUICK TOOLS & DRAWERS (Right) ===== --}}
        <div class="flex items-center gap-1.5 md:gap-2 flex-1 min-w-0 pl-2 md:pl-3 justify-end">
            @include('livewire.components.footer.parts.quick-tools')
        </div>

    </div>

    {{-- ═══════════════════════════════════════════ --}}
    {{-- MINI TERMINAL DRAWER (slide-up)           --}}
    {{-- ═══════════════════════════════════════════ --}}
    <div
        x-show="terminalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-full"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-full"
        class="absolute bottom-full left-0 right-0 h-64 bg-gradient-to-b from-nexus-900 to-black border-t border-accent-cyan/30 shadow-2xl overflow-hidden"
        style="display: none;"
        x-cloak
    >
        <div class="flex flex-col h-full">
            {{-- Terminal Header --}}
            <div class="flex items-center justify-between px-3 py-1 bg-nexus-900/80 border-b border-accent-cyan/20">
                <span class="text-xs text-accent-cyan font-semibold flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    Artisan Terminal
                </span>
                <button @click="terminalOpen = false" class="text-nexus-400 hover:text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            {{-- Command Output --}}
            <div class="flex-1 p-2 overflow-y-auto font-mono text-xs text-accent-green/70 bg-black/40" id="terminal-output">
                <div class="mb-1 space-y-0.5">
                    <div class="text-nexus-400">NexusSoul Terminal v1.0 ready.</div>
                    <div class="text-nexus-500">Type artisan commands below. Output appears here.</div>
                </div>
            </div>

            {{-- Command Line --}}
            <div class="flex items-center px-2 py-1 bg-nexus-800 border-t border-nexus-700/30">
                <span class="text-accent-cyan mr-2">$</span>
                <input
                    type="text"
                    x-model="terminalCommand"
                    @keydown.enter.prevent="executeTerminalCommand()"
                    @keydown.up.prevent="commandHistoryUp()"
                    @keydown.down.prevent="commandHistoryDown()"
                    class="flex-1 bg-transparent text-nexus-100 placeholder-nexus-500 outline-none font-mono text-xs focus:shadow-[0_0_10px_rgba(6,182,212,.3)]"
                    placeholder="artisan command..."
                    autocomplete="off"
                >
                <button @click="executeTerminalCommand()" class="px-2 py-0.5 bg-accent-cyan/15 text-accent-cyan rounded text-xs hover:bg-accent-cyan/25 border border-accent-cyan/30 transition-colors">
                    Run
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════ --}}
    {{-- SCRATCHPAD DRAWER (bottom-up)             --}}
    {{-- ═══════════════════════════════════════════ --}}
    <div
        x-show="scratchpadOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-full"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-full"
        class="absolute bottom-full left-0 right-0 h-80 bg-nexus-800/95 border-t border-accent-purple/30 shadow-2xl flex flex-col backdrop-blur-xl"
        style="display: none;"
        x-cloak
    >
        <div class="flex items-center justify-between px-3 py-2 bg-accent-purple/10 border-b border-accent-purple/25">
            <span class="text-xs text-accent-purple font-semibold flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Scratchpad
            </span>
            <div class="flex items-center gap-2">
                <button @click="saveScratchpad()" class="px-2 py-0.5 text-xs text-accent-green hover:bg-accent-green/10 rounded transition-colors">Save</button>
                <button @click="clearScratchpad()" class="px-2 py-0.5 text-xs text-accent-red hover:bg-accent-red/10 rounded transition-colors">Clear</button>
                <button @click="scratchpadOpen = false" class="text-nexus-400 hover:text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>
        <div class="flex-1 p-2">
            <textarea
                x-model="scratchpadContent"
                class="w-full h-full bg-nexus-900/50 border border-nexus-700/30 rounded p-2 text-xs font-mono text-nexus-200 placeholder-nexus-600 resize-none focus:outline-none focus:border-accent-purple/40 transition-colors"
                placeholder="Jot down quick notes, code snippets, or thoughts…"></textarea>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════ --}}
    {{-- ALPINE STORE                             --}}
    {{-- ═══════════════════════════════════════════ --}}
    <script>
        function footerTelemetryStore() {
            return {
                terminalOpen: false,
                terminalCommand: '',
                scratchpadOpen: false,
                scratchpadContent: @json($scratchpadContent),
                commandHistory: [],
                historyIndex: -1,

                init() {
                    window.addEventListener('open-terminal',   () => this.terminalOpen   = true);
                    window.addEventListener('open-scratchpad', () => this.scratchpadOpen = true);

                    setInterval(() => {
                        @if(\Illuminate\Support\Facades\Cache::get('settings.telemetry_enabled', true))
                            Livewire.emit('refreshServerMetrics');
                            Livewire.emit('refreshAiHubMetrics');
                            Livewire.emit('refreshLogMetrics');
                        @endif
                    }, 5000);
                },

                executeTerminalCommand() {
                    if (!this.terminalCommand.trim()) return;
                    this.commandHistory.push(this.terminalCommand);
                    this.historyIndex = this.commandHistory.length;
                    Livewire.emit('execute-artisan-command', this.terminalCommand);
                    this.terminalCommand = '';
                },

                commandHistoryUp() {
                    if (this.historyIndex > 0) {
                        this.historyIndex--;
                        this.terminalCommand = this.commandHistory[this.historyIndex];
                    }
                },

                commandHistoryDown() {
                    if (this.historyIndex < this.commandHistory.length - 1) {
                        this.historyIndex++;
                        this.terminalCommand = this.commandHistory[this.historyIndex];
                    } else {
                        this.historyIndex = this.commandHistory.length;
                        this.terminalCommand = '';
                    }
                },

                saveScratchpad() {
                    Livewire.emit('save-scratchpad', this.scratchpadContent);
                    window.dispatchEvent(new CustomEvent('scratchpad-saved'));
                },

                clearScratchpad() {
                    this.scratchpadContent = '';
                    Livewire.emit('clear-scratchpad');
                }
            }
        }
    </script>

</footer>
