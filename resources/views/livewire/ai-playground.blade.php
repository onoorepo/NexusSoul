<div class="p-6 bg-[#161b22] border border-gray-800 rounded-xl space-y-6">
    <h2 class="text-xl font-bold text-white">AI Playground</h2>

    <!-- Model Selection -->
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-xs text-gray-500 uppercase mb-1">Provider</label>
            <select wire:model="selectedProvider" class="w-full bg-gray-900 border border-gray-700 rounded px-3 py-2 text-sm text-white">
                @foreach($providers as $p)
                    <option value="{{ $p['slug'] }}">{{ $p['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 uppercase mb-1">Model</label>
            <select wire:model="selectedModel" class="w-full bg-gray-900 border border-gray-700 rounded px-3 py-2 text-sm text-white">
                @foreach($models as $m)
                    <option value="{{ $m['id'] }}">{{ $m['displayName'] ?? $m['id'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Prompt -->
    <div>
        <label class="block text-xs text-gray-500 uppercase mb-1">Prompt</label>
        <textarea wire:model="prompt" rows="4" class="w-full bg-gray-900 border border-gray-700 rounded px-3 py-2 text-sm text-white focus:outline-none focus:border-blue-500" placeholder="Enter your prompt..."></textarea>
    </div>

    <!-- Options -->
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-xs text-gray-500 uppercase mb-1">Temperature: {{ $temperature }}</label>
            <input type="range" min="0" max="2" step="0.1" wire:model="temperature" class="w-full">
        </div>
        <div>
            <label class="block text-xs text-gray-500 uppercase mb-1">Max Tokens</label>
            <input type="number" wire:model="maxTokens" min="1" max="8192" class="w-full bg-gray-900 border border-gray-700 rounded px-3 py-2 text-sm text-white">
        </div>
    </div>

    <!-- Output Format -->
    <div>
        <label class="block text-xs text-gray-500 uppercase mb-1">Output Format</label>
        <select wire:model="outputFormat" class="bg-gray-900 border border-gray-700 rounded px-3 py-2 text-sm text-white">
            <option value="raw">Raw</option>
            <option value="json">JSON</option>
            <option value="markdown">Markdown</option>
            <option value="code_only">Code Only</option>
            <option value="structured">Structured</option>
        </select>
    </div>

    <!-- Actions -->
    <div class="flex gap-2">
        <button wire:click="generate" wire:loading.attr="disabled" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded font-bold disabled:opacity-50">
            <span wire:loading.remove>Generate</span>
            <span wire:loading>Processing...</span>
        </button>
        <button wire:click="syncModels" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded">
            Sync Models
        </button>
    </div>

    <!-- Error -->
    @if($error)
        <div class="p-3 bg-red-900/30 border border-red-500/50 text-red-300 rounded text-sm">
            Error: {{ $error }}
        </div>
    @endif

    <!-- Result -->
    @if($result)
        <div>
            <h3 class="text-sm font-bold text-white uppercase mb-2">Result</h3>
            <pre class="p-4 bg-gray-900 border border-gray-700 rounded text-xs text-gray-300 overflow-auto max-h-96 whitespace-pre-wrap">{{ $result }}</pre>
        </div>
    @endif

    <!-- Compare Section -->
    <div class="pt-6 border-t border-gray-700">
        <h3 class="text-lg font-bold text-white mb-4">Compare Models</h3>
        <div class="flex gap-2 mb-4">
            <button wire:click="addComparisonTarget" class="px-3 py-1 bg-purple-600 hover:bg-purple-500 text-white rounded text-xs">
                Add Current to Compare
            </button>
            <button wire:click="compare" wire:loading.attr="disabled" class="px-3 py-1 bg-green-600 hover:bg-green-500 text-white rounded text-xs">
                Compare All
            </button>
        </div>
        <div class="flex flex-wrap gap-2 mb-4">
            @foreach($comparisonTargets as $idx => $target)
                <span class="inline-flex items-center gap-1 px-2 py-1 bg-gray-800 rounded text-xs text-gray-300">
                    {{ $target }}
                    <button wire:click="removeComparisonTarget('{{ $target }}')" class="text-red-400 hover:text-red-300">&times;</button>
                </span>
            @endforeach
        </div>
        @if(!empty($comparisonResults))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($comparisonResults as $target => $resp)
                    <div class="p-4 bg-gray-900 border border-gray-700 rounded">
                        <h4 class="text-sm font-bold text-blue-400 mb-2">{{ $target }}</h4>
                        @if($resp->isSuccess())
                            <pre class="text-xs text-gray-300 whitespace-pre-wrap">{{ $resp->content }}</pre>
                            <div class="mt-2 text-xs text-gray-500">
                                Tokens: {{ $resp->tokensIn }}/{{ $resp->tokensOut }} | Latency: {{ $resp->latencyMs }}ms
                            </div>
                        @else
                            <div class="text-red-400 text-xs">Error: {{ $resp->error }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
