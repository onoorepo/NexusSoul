<header
    x-data="{ open: false }"
    {{ $classes ?? $this->headerClasses() }}
>
    <div :class="isCompact ? 'px-4 h-12' : 'px-4 md:px-6 h-16'" class="flex items-center justify-between">
        <!-- Brand -->
        <a href="{{ route('home') }}" class="flex items-center gap-3 flex-shrink-0">
            <div class="w-8 h-8 rounded bg-gradient-to-br from-blue-600 to-purple-600 flex items-center justify-center font-black text-white shadow-lg shadow-blue-500/20">NS</div>
            <span class="font-bold tracking-widest text-white uppercase hidden sm:block">Nexus<span class="text-blue-500">Soul</span></span>
        </a>

        <!-- Omni-Create Dropdown (PLUS BUTTON) -->
        <div class="relative ml-4" x-data="{ omniOpen: false }">
            <button @click="omniOpen = !omniOpen" @click.away="omniOpen = false"
                    class="group relative flex items-center justify-center w-10 h-10 rounded-full bg-gray-900 border border-purple-500/50 shadow-[0_0_15px_rgba(168,85,247,0.4)] hover:shadow-[0_0_25px_rgba(168,85,247,0.6)] hover:border-blue-400 transition-all duration-300">
                <svg class="w-6 h-6 text-purple-400 group-hover:text-blue-400 group-hover:rotate-90 transition-all duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                </svg>
                <!-- Glowing Border Effect -->
                <div class="absolute inset-0 rounded-full bg-gradient-to-r from-purple-600 to-blue-600 opacity-20 group-hover:opacity-40 blur-sm -z-10"></div>
            </button>

            <!-- Dropdown Menu -->
            <div x-show="omniOpen" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 class="absolute top-full left-0 mt-3 w-72 bg-[#0d1117]/95 backdrop-blur-xl border border-purple-500/30 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.5),0_0_20px_rgba(168,85,247,0.1)] overflow-hidden z-[100]">
                
                <div class="p-2 grid grid-cols-1 gap-1">
                    <button wire:click="triggerQuickAddContact" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-purple-500/10 text-gray-300 hover:text-white transition-all group">
                        <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center border border-blue-500/20 group-hover:border-blue-500/50">
                            <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        </div>
                        <div class="flex flex-col items-start">
                            <span class="text-sm font-bold">Quick Add Contact</span>
                            <span class="text-[10px] text-gray-500">Add to neural database</span>
                        </div>
                    </button>

                    <button wire:click="triggerQuickSendMessage" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-green-500/10 text-gray-300 hover:text-white transition-all group">
                        <div class="w-8 h-8 rounded-lg bg-green-500/10 flex items-center justify-center border border-green-500/20 group-hover:border-green-500/50">
                            <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                        </div>
                        <div class="flex flex-col items-start">
                            <span class="text-sm font-bold">Send Quick Message</span>
                            <span class="text-[10px] text-gray-500">Direct WhatsApp uplink</span>
                        </div>
                    </button>

                    <button wire:click="triggerQuickAddGlobalAiRule" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-purple-500/10 text-gray-300 hover:text-white transition-all group">
                        <div class="w-8 h-8 rounded-lg bg-purple-500/10 flex items-center justify-center border border-purple-500/20 group-hover:border-purple-500/50">
                            <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <div class="flex flex-col items-start">
                            <span class="text-sm font-bold">Global AI Rule</span>
                            <span class="text-[10px] text-gray-500">Inject into Pinecone memory</span>
                        </div>
                    </button>

                    <button wire:click="triggerSpawnAgentTask" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-amber-500/10 text-gray-300 hover:text-white transition-all group">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/10 flex items-center justify-center border border-amber-500/20 group-hover:border-amber-500/50">
                            <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <div class="flex flex-col items-start">
                            <span class="text-sm font-bold">Spawn Agent Task</span>
                            <span class="text-[10px] text-gray-500">Autonomous mission trigger</span>
                        </div>
                    </button>

                    <button wire:click="triggerQuickAddContactNote" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-cyan-500/10 text-gray-300 hover:text-white transition-all group">
                        <div class="w-8 h-8 rounded-lg bg-cyan-500/10 flex items-center justify-center border border-cyan-500/20 group-hover:border-cyan-500/50">
                            <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </div>
                        <div class="flex flex-col items-start">
                            <span class="text-sm font-bold">Add Contact Note</span>
                            <span class="text-[10px] text-gray-500">Quick observation log</span>
                        </div>
                    </button>

                    <button wire:click="triggerDraftGatekeeperApproval" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-red-500/10 text-gray-300 hover:text-white transition-all group">
                        <div class="w-8 h-8 rounded-lg bg-red-500/10 flex items-center justify-center border border-red-500/20 group-hover:border-red-500/50">
                            <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div class="flex flex-col items-start">
                            <span class="text-sm font-bold">Gatekeeper Approval</span>
                            <span class="text-[10px] text-gray-500">Draft security override</span>
                        </div>
                    </button>

                     <button wire:click="triggerQuickScheduleMessage" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-indigo-500/10 text-gray-300 hover:text-white transition-all group">
                         <div class="w-8 h-8 rounded-lg bg-indigo-500/10 flex items-center justify-center border border-indigo-500/20 group-hover:border-indigo-500/50">
                             <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                         </div>
                         <div class="flex flex-col items-start">
                             <span class="text-sm font-bold">Schedule Message</span>
                             <span class="text-[10px] text-gray-500">WAHA queue delay</span>
                         </div>
                     </button>

                     <!-- Quick Log Error -->
                     <button wire:click="triggerQuickLogError" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-red-500/10 text-gray-300 hover:text-white transition-all group">
                         <div class="w-8 h-8 rounded-lg bg-red-500/10 flex items-center justify-center border border-red-500/20 group-hover:border-red-500/50">
                             <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                         </div>
                         <div class="flex flex-col items-start">
                             <span class="text-sm font-bold">Quick Log Error</span>
                             <span class="text-[10px] text-gray-500">Report system anomaly</span>
                         </div>
                     </button>

                     <!-- Quick AI Consult -->
                     <button wire:click="triggerQuickAIConsult" @click="omniOpen = false" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-blue-500/10 text-gray-300 hover:text-white transition-all group">
                         <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center border border-blue-500/20 group-hover:border-blue-500/50">
                             <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15c1.66 0 2.99-1.368 2.99-3 0-1.631-1.33-2.96-2.99-2.96m4.343.003c-1.133 0-2.056-.907-2.056-2.024 0-1.117.923-2.024 2.056-2.024"/></svg>
                         </div>
                         <div class="flex flex-col items-start">
                             <span class="text-sm font-bold">Quick AI Consult</span>
                             <span class="text-[10px] text-gray-500">Direct prompt-to-model</span>
                         </div>
                     </button>
                 </div>
            </div>
        </div>

        <!-- Desktop Navigation — Grouped with Dropdowns -->
        <nav class="hidden lg:flex items-center gap-1 ml-6 border-l border-gray-700 pl-6">
            <!-- Communications Hub (Dropdown) -->
            <div class="relative" x-data="{ commOpen: false }">
                <button @click="commOpen = !commOpen" @click.away="commOpen = false"
                        class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center gap-1
                               {{ Request::is('contacts') || Request::is('tasks') || Request::is('nexus-web') || Request::is('nexus-live') ? 'bg-blue-500/10 text-blue-400' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/></svg>
                    <span>Communications</span>
                    <svg class="w-3 h-3 transition-transform" :class="{ 'rotate-180': commOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="commOpen" x-transition class="absolute top-full left-0 mt-1 w-56 bg-[#161b22] border border-gray-800 rounded-xl shadow-xl overflow-hidden z-50">
                    <a href="{{ route('contacts') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('contacts') ? 'bg-blue-500/10 text-blue-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span class="text-sm">All Contacts</span>
                    </a>
                    <a href="{{ route('tasks') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('tasks') ? 'bg-blue-500/10 text-blue-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span class="text-sm">Agent Tasks</span>
                    </a>
                    <a href="{{ route('nexus-web') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('nexus-web') ? 'bg-blue-500/10 text-blue-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        <span class="text-sm">Nexus Web</span>
                    </a>
                    <div class="border-t border-gray-800 my-1"></div>
                    <a href="{{ route('nexus-live') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('nexus-live') ? 'bg-green-500/10 text-green-400 border border-green-500/30' : 'text-gray-300' }}">
                        <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                        <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        <span class="text-sm font-bold">Nexus Live</span>
                    </a>
                </div>
            </div>

            <!-- Intelligence Hub (Dropdown) -->
            <div class="relative" x-data="{ intelOpen: false }">
                <button @click="intelOpen = !intelOpen" @click.away="intelOpen = false"
                        class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center gap-1
                               {{ Request::is('memory') || Request::is('monitor') || Request::is('settings') ? 'bg-purple-500/10 text-purple-400' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                    <span>Intelligence</span>
                    <svg class="w-3 h-3 transition-transform" :class="{ 'rotate-180': intelOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="intelOpen" x-transition class="absolute top-full left-0 mt-1 w-56 bg-[#161b22] border border-gray-800 rounded-xl shadow-xl overflow-hidden z-50">
                    <a href="{{ route('memory') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('memory') ? 'bg-purple-500/10 text-purple-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        <span class="text-sm">Neural Memory</span>
                    </a>
                    <a href="{{ route('monitor') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('monitor') ? 'bg-purple-500/10 text-purple-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="text-sm">System Monitor</span>
                    </a>
                    <a href="{{ route('settings') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('settings') ? 'bg-pink-500/10 text-pink-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span class="text-sm">AI Model Hub</span>
                    </a>
                </div>
            </div>

            <!-- Tools Hub (Dropdown) -->
            <div class="relative" x-data="{ toolsOpen: false }">
                <button @click="toolsOpen = !toolsOpen" @click.away="toolsOpen = false"
                        class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center gap-1
                               {{ Request::is('tools') || Request::is('aihub') ? 'bg-orange-500/10 text-orange-400' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Tools</span>
                    <svg class="w-3 h-3 transition-transform" :class="{ 'rotate-180': toolsOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="toolsOpen" x-transition class="absolute top-full left-0 mt-1 w-56 bg-[#161b22] border border-gray-800 rounded-xl shadow-xl overflow-hidden z-50">
                    <a href="{{ route('tools') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('tools') ? 'bg-orange-500/10 text-orange-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="text-sm">Tools Dashboard</span>
                    </a>
                    <a href="{{ route('aihub') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-800 transition-colors {{ Request::is('aihub') ? 'bg-orange-500/10 text-orange-400' : 'text-gray-300' }}">
                        <svg class="w-4 h-4 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                        <span class="text-sm">AI Playground</span>
                    </a>
                </div>
            </div>

            <!-- Settings (inline) -->
            <a href="{{ route('settings') }}" class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center gap-1
                   {{ Request::is('settings') ? 'bg-blue-500/10 text-blue-400' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span class="hidden sm:inline">Settings</span>
            </a>

            <!-- AI Monitoring Panel (Desktop Only) -->
            <div class="hidden lg:flex items-center gap-4 ml-4 border-l border-gray-700 pl-6" x-data="{
                modelOpen: false,
                personaOpen: false,
                getKeyColorClass() {
                    return {
                        'active': 'bg-green-500 shadow-[0_0_8px_#22c55e]',
                        'expired': 'bg-red-500',
                        'exhausted': 'bg-red-500',
                        'cooling-down': 'bg-amber-500',
                        'none': 'bg-gray-500',
                        'unavailable': 'bg-gray-500'
                    }[this.activeKeyStatus] || 'bg-gray-500';
                }
            }">
                <!-- Token Burn Counter -->
                <div class="flex flex-col items-end" title="Daily token consumption: {{ number_format($dailyTokenBurn) }} tokens">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-purple-500 animate-pulse shadow-[0_0_8px_#a855f7]"></span>
                        <span class="text-[10px] text-gray-500 uppercase tracking-wider">Tokens</span>
                    </div>
                    <span class="text-sm font-mono text-purple-400 font-bold">
                        {{ number_format($dailyTokenBurn) }}
                    </span>
                </div>

         <!-- Active Key Indicator -->
                 <div class="flex flex-col items-end" title="Active API key slot: {{ $activeKeySlot }} ({{ $activeKeyStatus }})">
                     <span class="text-[10px] text-gray-500 uppercase tracking-wider">Key Slot</span>
                     <div class="flex items-center gap-1.5">
                         <span class="w-2 h-2 rounded-full"
                               :class="getKeyColorClass() + ' animate-pulse'"></span>
                         <span class="text-sm text-white font-bold">#{{ $activeKeySlot }}</span>
                     </div>
                 </div>

                 <!-- Global Search Trigger -->
                 <button wire:click="openSearch"
                         title="Global Search (CMD+K)"
                         class="group relative flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-800/50 border border-purple-500/20 hover:border-blue-400/50 transition-all hover:shadow-lg hover:shadow-blue-500/10">
                     <svg class="w-4 h-4 text-gray-400 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                     </svg>
                     <span class="text-xs text-gray-300 hidden sm:inline">Search</span>
                     <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 text-[10px] font-mono text-gray-500 bg-gray-900/80 rounded border border-gray-700 group-hover:border-blue-500/30">⌘K</kbd>
                 </button>

                <!-- Model Switcher Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" @click.away="open = false"
                            class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-800 border border-purple-500/30 hover:border-purple-400 transition-colors">
                        <span class="text-[10px] text-gray-500">Model</span>
                        <span class="text-sm text-purple-300 font-medium">{{ $currentModel }}</span>
                        <svg class="w-3 h-3 text-gray-400 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open" x-transition class="absolute right-0 mt-1 w-48 bg-[#161b22] border border-gray-800 rounded-xl shadow-xl z-50 max-h-60 overflow-y-auto">
                        @foreach($availableModels as $model)
                            <button wire:click="switchModel('{{ $model['id'] }}')"
                                    @click="open = false"
                                    class="w-full px-4 py-2 text-left text-sm {{ $currentModel === $model['id'] ? 'bg-purple-500/20 text-purple-300 border-l-2 border-purple-500' : 'text-gray-300 hover:bg-gray-800' }}">
                                {{ $model['displayName'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Persona Indicator Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" @click.away="open = false"
                            class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-800/50 border border-purple-500/20 hover:border-purple-400/50 transition-colors">
                        <span class="text-[10px] text-gray-500">Persona</span>
                        <span class="text-sm text-purple-300 font-medium">
                            {{ $availablePersonas[$currentPersona] ?? $currentPersona }}
                        </span>
                        <svg class="w-3 h-3 text-gray-400 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open" x-transition class="absolute right-0 mt-1 w-56 bg-[#161b22] border border-gray-800 rounded-xl shadow-xl z-50">
                        @foreach($availablePersonas as $key => $label)
                            <button wire:click="switchPersona('{{ $key }}')"
                                    @click="open = false"
                                    class="w-full px-4 py-2 text-left text-sm {{ $currentPersona === $key ? 'bg-purple-500/20 text-purple-300 border-l-2 border-purple-500' : 'text-gray-300 hover:bg-gray-800' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Force Rotation Button -->
                <button wire:click="forceKeyRotation"
                        wire:loading.attr="disabled"
                        :disabled="$isRotating"
                        title="Force API key rotation (manual override)"
                        class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-sm font-bold transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-lg shadow-purple-500/20">
                    <svg class="w-4 h-4" :class="{ 'animate-spin': $isRotating }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span x-show="!$isRotating">Rotate</span>
                    <span x-show="$isRotating">Rotating...</span>
                </button>
         </div>
     </div>

     <!-- UI Control Toggles -->
     <div class="hidden lg:flex items-center gap-2 ml-4 border-l border-gray-700 pl-6">
         <!-- Theme Toggle -->
         <button wire:click="cycleTheme"
                 title="Cycle theme: Cyberpunk / Matrix / Mono"
                 class="group relative w-10 h-10 rounded-full bg-gray-900 border border-gray-700 hover:border-blue-500/50 flex items-center justify-center transition-all hover:shadow-lg hover:shadow-blue-500/20">
             <div class="w-5 h-5 rounded-full
                {{ $theme === 'cyberpunk' ? 'bg-gradient-to-br from-blue-500 to-purple-600' : '' }}
                {{ $theme === 'matrix' ? 'bg-gradient-to-br from-green-500 to-emerald-600' : '' }}
                {{ $theme === 'mono' ? 'bg-gradient-to-br from-gray-400 to-gray-600' : '' }}">
             </div>
             <div class="absolute inset-0 rounded-full bg-blue-500/0 group-hover:bg-blue-500/10 blur-md transition-all"></div>
         </button>

         <!-- Compact Toggle -->
         <button wire:click="toggleCompact"
                 title="Toggle compact/expanded header"
                 class="group relative w-10 h-10 rounded-full bg-gray-900 border border-gray-700 hover:border-blue-500/50 flex items-center justify-center transition-all hover:shadow-lg hover:shadow-blue-500/20">
             <svg class="w-4 h-4 text-gray-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                @if($isCompact)
                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                @else
                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6h12v12H6z"/>
                @endif
             </svg>
             <div class="absolute inset-0 rounded-full bg-blue-500/0 group-hover:bg-blue-500/10 blur-md transition-all"></div>
         </button>

         <!-- Blur/Privacy Toggle -->
         <button wire:click="toggleBlur"
                 title="Toggle blur/privacy mode"
                 class="group relative w-10 h-10 rounded-full bg-gray-900 border border-gray-700 hover:border-blue-500/50 flex items-center justify-center transition-all hover:shadow-lg hover:shadow-blue-500/20">
             <svg class="w-4 h-4 text-gray-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                @if($isBlurred)
                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.333m0 0L9 9"/>
                @else
                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                @endif
             </svg>
             @if($isBlurred)
             <div class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-green-500 shadow-[0_0_8px_#22c55e]"></div>
             @endif
             <div class="absolute inset-0 rounded-full bg-blue-500/0 group-hover:bg-blue-500/10 blur-md transition-all"></div>
         </button>

          <!-- System Status Quick-Link -->
          <a href="{{ route('monitor') }}"
             title="System Status & AI Monitor"
             class="group relative w-10 h-10 rounded-full bg-gray-900 border border-gray-700 hover:border-blue-500/50 flex items-center justify-center transition-all hover:shadow-lg hover:shadow-blue-500/20">
              <svg class="w-4 h-4 text-gray-400 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z"/>
              </svg>
              <div class="absolute inset-0 rounded-full bg-blue-500/0 group-hover:bg-blue-500/10 blur-md transition-all"></div>
          </a>

          <!-- Crisis Control Dropdown -->
          <div class="relative" x-data="{ crisisOpen: false }">
              <button @click="crisisOpen = !crisisOpen" @click.away="crisisOpen = false"
                      title="Crisis Control & Operational Overrides"
                      class="group relative w-10 h-10 rounded-full bg-gray-900 border border-red-900/50 hover:border-red-500/70 flex items-center justify-center transition-all hover:shadow-lg hover:shadow-red-500/20">
                  <svg class="w-5 h-5 text-gray-400 group-hover:text-red-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                  </svg>
                  <!-- Emergency glow -->
                  <div class="absolute inset-0 rounded-full bg-red-500/0 group-hover:bg-red-500/10 blur-md transition-all"></div>
              </button>

              <div x-show="crisisOpen"
                   x-transition:enter="transition ease-out duration-200"
                   x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                   x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                   x-transition:leave="ease-in duration-150"
                   x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                   x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                   class="absolute top-full right-0 mt-2 w-80 bg-[#0d1117]/95 backdrop-blur-xl border border-red-500/30 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.7),0_0_30px_rgba(239,68,68,0.2)] overflow-hidden z-[110]">

                  <!-- Header -->
                  <div class="px-4 py-3 border-b border-gray-800 flex items-center justify-between bg-red-900/10">
                      <div class="flex items-center gap-2">
                          <span class="w-2 h-2 rounded-full"
                                :class="$wire.aiKillSwitch ? 'bg-red-500 animate-pulse shadow-[0_0_8px_#ef4444]' : 'bg-green-500'"></span>
                          <span class="text-sm font-bold text-white">CRISIS CONTROL</span>
                      </div>
                      <div class="text-[10px] text-gray-500 font-mono uppercase tracking-wider"
                           x-text="$wire.aiKillSwitch ? 'AI STOPPED' : 'SYSTEM NORMAL'"></div>
                  </div>

                  <div class="p-2 grid grid-cols-1 gap-1">
                      
                      <!-- Global AI Kill-Switch -->
                      <div class="relative">
                          <button wire:click="toggleAiKillSwitch"
                                  :class="$wire.confirmKillSwitch ? 'bg-red-600/20 border-red-500/50' : 'hover:bg-gray-800/50'"
                                  class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border transition-all group">
                              <div class="w-8 h-8 rounded-lg flex items-center justify-center border"
                                   :class="$wire.aiKillSwitch ? 'bg-red-500/20 border-red-500/50' : 'bg-gray-800 border-gray-700'">
                                  <svg class="w-4 h-4" :class="$wire.aiKillSwitch ? 'text-red-400' : 'text-gray-400'"
                                       fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                  </svg>
                              </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold"
                                        :class="$wire.aiKillSwitch ? 'text-red-400' : 'text-gray-300'">AI Kill-Switch</span>
                                  <span class="text-[10px] text-gray-500">Emergency stop all AI</span>
                              </div>
                              <div x-show="$wire.confirmKillSwitch" class="text-xs text-red-400 animate-pulse">
                                  CONFIRM?
                              </div>
                          </button>
                      </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold"
                                        :class="$wire.aiKillSwitch ? 'text-red-400' : 'text-gray-300'">AI Kill-Switch</span>
                                  <span class="text-[10px] text-gray-500">Emergency stop all AI</span>
                              </div>
                              <div x-show="$wire.confirmKillSwitch" class="text-xs text-red-400 animate-pulse">
                                  CONFIRM?
                              </div>
                          </button>
                      </div>

                      <!-- Master Copilot Mode -->
                      <div class="relative">
                          <button wire:click="toggleCopilotForce"
                                  :class="$wire.confirmCopilot ? 'bg-blue-600/20 border-blue-500/50' : 'hover:bg-gray-800/50'"
                                  class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border transition-all group">
                              <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center border border-blue-500/20">
                                  <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m2 0v4m0-4H9m11 4v-4m0 4h.01M5 21a2 2 0 01-2-2V7a2 2 0 012-2h10a2 2 0 012 2v8a2 2 0 01-2 2H5z"/>
                                  </svg>
                              </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold text-cyan-400">Copilot Mode Force</span>
                                  <span class="text-[10px] text-gray-500">Manual override enabled</span>
                              </div>
                              <div x-show="$wire.confirmCopilot" class="text-xs text-blue-400 animate-pulse">CONFIRM?</div>
                          </button>
                      </div>

                      <!-- Shadow Mode (RLHF) -->
                      <div class="relative">
                          <button wire:click="toggleShadowMode"
                                  :class="$wire.confirmShadow ? 'bg-purple-600/20 border-purple-500/50' : 'hover:bg-gray-800/50'"
                                  class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border transition-all group">
                              <div class="w-8 h-8 rounded-lg bg-purple-500/10 flex items-center justify-center border border-purple-500/20">
                                  <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                  </svg>
                              </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold text-purple-400">Shadow Mode</span>
                                  <span class="text-[10px] text-gray-500">RLHF — record only</span>
                              </div>
                              <div x-show="$wire.confirmShadow" class="text-xs text-purple-400 animate-pulse">CONFIRM?</div>
                          </button>
                      </div>

                      <!-- Focus / DND Mode -->
                      <div class="relative">
                          <button wire:click="toggleDndMode"
                                  :class="$wire.confirmDnd ? 'bg-indigo-600/20 border-indigo-500/50' : 'hover:bg-gray-800/50'"
                                  class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border transition-all group">
                              <div class="w-8 h-8 rounded-lg bg-indigo-500/10 flex items-center justify-center border border-indigo-500/20">
                                  <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/>
                                  </svg>
                              </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold text-indigo-400">Focus / DND</span>
                                  <span class="text-[10px] text-gray-500">Mute notifications</span>
                              </div>
                              <div x-show="$wire.confirmDnd" class="text-xs text-indigo-400 animate-pulse">CONFIRM?</div>
                          </button>
                      </div>

                      <!-- Emergency Throttle -->
                      <div class="relative">
                          <button wire:click="toggleEmergencyThrottle"
                                  :class="$wire.confirmThrottle ? 'bg-amber-600/20 border-amber-500/50' : 'hover:bg-gray-800/50'"
                                  class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border transition-all group">
                              <div class="w-8 h-8 rounded-lg bg-amber-500/10 flex items-center justify-center border border-amber-500/20">
                                  <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                  </svg>
                              </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold text-amber-400">Emergency Throttle</span>
                                  <span class="text-[10px] text-gray-500">Safe-mode API usage</span>
                              </div>
                              <div x-show="$wire.confirmThrottle" class="text-xs text-amber-400 animate-pulse">CONFIRM?</div>
                          </button>
                      </div>

                      <div class="border-t border-gray-800 my-1"></div>

                      <!-- Restart Horizon -->
                      <div class="relative">
                          <button wire:click="restartHorizon"
                                  :class="$wire.confirmRestartHorizon ? 'bg-red-600/20 border-red-500/50' : 'hover:bg-gray-800/50'"
                                  class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-red-900/30 transition-all group">
                              <div class="w-8 h-8 rounded-lg bg-red-500/10 flex items-center justify-center border border-red-500/20">
                                  <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                  </svg>
                              </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold text-red-400">Restart Horizon</span>
                                  <span class="text-[10px] text-gray-500">Requeue all workers</span>
                              </div>
                              <div x-show="$wire.confirmRestartHorizon" class="text-xs text-red-400 animate-pulse">CONFIRM?</div>
                          </button>
                      </div>

                      <!-- Clear App Cache -->
                      <div class="relative">
                          <button wire:click="clearAppCache"
                                  :class="$wire.confirmClearCache ? 'bg-amber-600/20 border-amber-500/50' : 'hover:bg-gray-800/50'"
                                  class="w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-amber-900/30 transition-all group">
                              <div class="w-8 h-8 rounded-lg bg-amber-500/10 flex items-center justify-center border border-amber-500/20">
                                  <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                  </svg>
                              </div>
                              <div class="flex flex-col items-start flex-1">
                                  <span class="text-sm font-bold text-amber-400">Clear App Cache</span>
                                  <span class="text-[10px] text-gray-500">Flush Laravel cache</span>
                              </div>
                              <div x-show="$wire.confirmClearCache" class="text-xs text-amber-400 animate-pulse">CONFIRM?</div>
                          </button>
                      </div>

                  </div>
              </div>
          </div>
      </div>

      <!-- Mobile Navigation -->
 <div x-show="open" @click.away="open = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="md:hidden bg-[#0f121a] border-t border-gray-800 shadow-2xl">
        <div class="px-6 py-4 flex flex-col gap-2">
            <!-- Quick Actions Mobile Row -->
            <div class="flex items-center gap-2 pb-2 border-b border-gray-800">
                <a href="{{ route('contacts') }}#create" class="flex-1 flex flex-col items-center gap-1 p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    <span class="text-[10px]">New Contact</span>
                </a>
                <a href="{{ route('tasks') }}#create" class="flex-1 flex flex-col items-center gap-1 p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span class="text-[10px]">New Task</span>
                </a>
                <a href="{{ route('nexus-web') }}" class="flex-1 flex flex-col items-center gap-1 p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    <span class="text-[10px]">Chat</span>
                </a>
                <button class="flex-1 flex flex-col items-center gap-1 p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="text-[10px]">Help</span>
                </button>
            </div>

            <!-- Main Navigation Mobile -->
            <div class="flex flex-col gap-1">
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Communications</div>
                <a href="{{ route('contacts') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('contacts') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">Contacts</a>
                <a href="{{ route('tasks') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('tasks') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">Agent Tasks</a>
                <a href="{{ route('nexus-web') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('nexus-web') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">Nexus Web</a>
                <a href="{{ route('nexus-live') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('nexus-live') ? 'bg-green-600 text-white shadow-lg shadow-green-600/20 flex items-center gap-2' : 'text-green-500 hover:bg-green-500/10' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                    Nexus Live
                </a>

                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1 mt-2">Intelligence</div>
                <a href="{{ route('memory') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('memory') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">Neural Memory</a>
                <a href="{{ route('monitor') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('monitor') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">System Monitor</a>
                <a href="{{ route('gemini-manager') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('gemini-manager') ? 'bg-pink-600 text-white shadow-lg shadow-pink-600/20' : 'text-gray-400 hover:bg-gray-800' }}">Gemini Manager</a>

                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1 mt-2">Tools</div>
                <a href="{{ route('tools') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('tools') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">Tools Dashboard</a>
                <a href="{{ route('aihub') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('aihub') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">AI Playground</a>

                <div class="border-t border-gray-800 my-2"></div>
                <a href="{{ route('settings') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold {{ Request::is('settings') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'text-gray-400 hover:bg-gray-800' }}">Settings</a>
            </div>
        </div>
    </div>

    <!-- Real-time Echo Listener for AI Monitoring -->
    <script>
        document.addEventListener('livewire:load', function () {
            // Set up Echo listener for GeminiKeyRotated events
            if (window.Echo) {
                Echo.channel('system')
                    .listen('.GeminiKeyRotated', (e) => {
                        console.log('[Header] GeminiKeyRotated event received:', e);
                        // Refresh AI monitoring data
                        Livewire.emit('refreshAiMonitoring');
                    });
            }

            // Optional: Periodic token burn refresh every 30 seconds
            setInterval(() => {
                Livewire.emit('refreshTokenBurn');
            }, 30000);
        });
    </script>

    <!-- Search Overlay Modal (CMD+K) -->
    <div x-show="$wire.searchOpen" 
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[200] flex items-start justify-center pt-[15vh] px-4 pointer-events-none"
         x-data="{}"
         x-init="
             $watch(() => $wire.searchOpen, value => {
                 if (value) {
                     setTimeout(() => {
                         const input = $el.querySelector('input[type=text]');
                         if (input) input.focus();
                     }, 100);
                 }
             });
         "
         aria-modal="true"
         role="dialog"
         aria-label="Command Search">
        
        <!-- Backdrop with Glassmorphism -->
        <div @click="$wire.closeSearch()" 
             class="fixed inset-0 bg-black/60 backdrop-blur-md pointer-events-auto"></div>

        <!-- Search Modal -->
        <div class="relative w-full max-w-2xl pointer-events-auto"
             @keydown.arrow-down.prevent="$wire.selectNextResult()"
             @keydown.arrow-up.prevent="$wire.selectPreviousResult()"
             @keydown.enter.prevent="$wire.navigateToResult($wire.selectedResultIndex)">
            
            <div class="bg-[#0d1117]/95 backdrop-blur-xl border border-blue-500/30 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.7),0_0_30px_rgba(59,130,246,0.3)] overflow-hidden ring-1 ring-blue-500/20">
                
                <!-- Search Input -->
                <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-800">
                    <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" 
                           x-model="$wire.searchQuery"
                           placeholder="Jump to chat, task, memory, or command…"
                           class="flex-1 bg-transparent border-none outline-none text-white placeholder-gray-500 text-lg"
                           autofocus>
                    <div class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="px-2 py-1 bg-gray-800/50 rounded border border-gray-700">ESC</span>
                        <span>close</span>
                    </div>
                    <button @click="$wire.closeSearch()" 
                            class="p-1 rounded-full hover:bg-gray-700 text-gray-400 hover:text-white transition-colors"
                            title="Close search">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Search Results -->
                <div class="max-h-[50vh] overflow-y-auto p-2">
                    <!-- Empty State -->
                    <div x-show="!$wire.searchResults.length && $wire.searchQuery === ''" 
                         class="px-4 py-8 text-center text-gray-500">
                        <div class="text-sm">Type to search…</div>
                        <div class="text-xs mt-2 space-y-1">
                            <div class="text-blue-400">@username</div>
                            <div>Jump to chat</div>
                            <div class="text-purple-400 mt-1">#123</div>
                            <div>Jump to task</div>
                            <div class="text-cyan-400 mt-1">/pause</div>
                            <div>Quick command</div>
                            <div class="text-yellow-400 mt-1">mem: query</div>
                            <div>Search memory vectors</div>
                        </div>
                    </div>

                    <!-- Results List -->
                    <template x-for="(result, index) in $wire.searchResults" :key="index">
                        <div @click="$wire.navigateToResult(index)"
                             :class="index === $wire.selectedResultIndex ? 'bg-blue-500/20 border border-blue-500/30' : 'bg-transparent hover:bg-gray-800/50'"
                             class="flex items-start gap-3 p-3 rounded-xl transition-all cursor-pointer group mb-1">
                            
                            <!-- Icon badge -->
                            <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-gray-800 border border-gray-700 flex items-center justify-center mt-0.5"
                                 :class="result.icon || 'text-gray-400'">
                                <!-- Contact/Chat icon -->
                                <svg x-show="result.type === 'contact' || result.type === 'jump-to-chat'" 
                                     class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                <!-- Task icon -->
                                <svg x-show="result.type === 'task' || result.type === 'jump-to-task'" 
                                     class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                                <!-- Quick Command icon -->
                                <svg x-show="result.type === 'quick-command'" 
                                     class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <!-- Memory Vector icon -->
                                <svg x-show="result.type === 'memory-vector'" 
                                     class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                                <!-- Conversation icon -->
                                <svg x-show="result.type === 'conversation'" 
                                     class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                </svg>
                            </div>

                            <!-- Content -->
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-semibold text-white group-hover:text-blue-300 transition-colors"
                                     x-text="result.label"></div>
                                <div class="text-xs text-gray-400 mt-0.5" x-text="result.description || result.type"></div>
                            </div>

                            <!-- Selection indicator -->
                            <div x-show="index === $wire.selectedResultIndex" 
                                 class="flex-shrink-0 w-2 h-2 rounded-full bg-blue-500 shadow-[0_0_8px_#3b82f6] animate-pulse"></div>
                        </div>
                    </template>
                </div>

                <!-- Footer hint -->
                <div class="px-4 py-2 border-t border-gray-800 flex items-center justify-between text-xs text-gray-500">
                    <div class="flex items-center gap-3">
                        <span class="flex items-center gap-1">
                            <kbd class="px-1.5 py-0.5 bg-gray-800 rounded border border-gray-700">↑↓</kbd>
                            to navigate
                        </span>
                        <span class="flex items-center gap-1">
                            <kbd class="px-1.5 py-0.5 bg-gray-800 rounded border border-gray-700">↵</kbd>
                            to select
                        </span>
                    </div>
                    <div x-text="`${$wire.searchResults.length} result(s)`"></div>
                </div>
            </div>
        </div>
    </div>
</header>
