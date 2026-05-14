<footer class="bg-[#0b0e14] border-t border-gray-800 mt-auto" x-data="{ percent: 100, currentStep: 'System Ready.', actions: [], currentAction: null, isCompact: true }">
     <div class="max-w-7xl mx-auto px-6 py-4 flex flex-col md:flex-row items-center justify-between gap-4">
         <div class="flex items-center gap-4">
            <p class="text-xs text-gray-500 font-mono">
                &copy; {{ date('Y') }} SoulyCore / Team Onoo. All rights reserved.
            </p>
            <div class="hidden md:flex items-center gap-3 bg-[#161b22] px-3 py-1.5 rounded-md border border-gray-800">
                <template x-if="isCompact && actions.length === 0">
                    <svg class="h-3 w-3 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </template>
                <template x-if="!isCompact || actions.length > 0">
                    <svg class="h-3 w-3 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </template>
                <div class="flex flex-col w-48">
                    <div class="flex justify-between text-[10px] font-mono mb-1">
                        <span class="text-gray-400 truncate pr-2" x-text="currentAction && currentAction.description ? currentAction.description : currentStep"></span>
                        <span class="text-blue-400 flex-shrink-0" x-text="percent + '%'"></span>
                    </div>
                    <div class="w-full bg-gray-800 rounded-full h-1 overflow-hidden">
                        <div class="h-1 rounded-full bg-green-500 transition-all duration-300 ease-out" style="width: 100%;"></div>
                    </div>
                    <div x-show="actions.length > 1" class="text-[9px] text-gray-500 mt-1">
                        <span x-text="actions.length + ' actions queued'"></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="flex flex-col items-end gap-1">
            <div class="flex items-center gap-4 text-xs text-gray-500 font-mono">
                <span>Powered by Gemini 2.5 Flash</span>
                <span class="w-1 h-1 rounded-full bg-gray-600"></span>
                <span>Laravel v{{ Illuminate\Foundation\Application::VERSION }}</span>
                <span class="w-1 h-1 rounded-full bg-gray-600"></span>
                <span class="text-blue-500 font-bold">Hedra Master</span>
            </div>
            <livewire:footer-status />
        </div>
    </div>
</footer>
