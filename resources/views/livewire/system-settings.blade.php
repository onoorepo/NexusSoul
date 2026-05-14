<div class="space-y-8 max-w-6xl mx-auto">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-gray-800 pb-6">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="w-3 h-3 bg-blue-500 rounded-full animate-pulse shadow-[0_0_10px_rgba(59,130,246,0.8)]"></span>
                <span class="text-[10px] font-bold text-blue-500 uppercase tracking-widest font-mono">Neural Link Established</span>
            </div>
            <h1 class="text-4xl font-black text-white italic uppercase tracking-tighter">AI Model Hub</h1>
            <p class="text-sm text-gray-500 mt-1 font-mono">MULTI_PROVIDER_ORCHESTRATION // CENTRAL_AI_MANAGEMENT</p>
        </div>
        <div class="text-right">
            <span class="text-[10px] text-gray-600 font-mono block">UPTIME: 99.998%</span>
            <span class="text-[10px] text-gray-600 font-mono block">PROVIDERS: {{ $providers->count() }} ACTIVE</span>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="p-4 bg-blue-500/10 border border-blue-500/30 rounded-lg text-blue-400 text-xs font-mono flex items-center gap-3">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            {{ session('message') }}
        </div>
    @endif

    <form wire:submit.prevent="saveSettings" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Left Column --}}
            <div class="lg:col-span-1 space-y-6">

                {{-- Neural Gateway --}}
                <div class="nexus-border bg-[#161b22] p-6 rounded-2xl relative overflow-hidden group">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-blue-500/5 rounded-full -translate-y-12 translate-x-12 blur-2xl group-hover:bg-blue-500/10 transition-all"></div>
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-6 flex items-center gap-2">
                        <span class="w-1 h-3 bg-blue-500 rounded-full"></span>
                        Neural Gateway
                    </h3>

                    <div class="space-y-6">
                        {{-- AI Toggle --}}
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="font-bold text-gray-200 text-sm block">AI Autonomy</label>
                                <span class="text-[10px] text-gray-500 uppercase font-mono">Global Outbound Switch</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model="aiEnabled" class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-gray-400 after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600 shadow-inner"></div>
                            </label>
                        </div>

                        {{-- Fallback --}}
                        <div class="space-y-2">
                            <label class="font-bold text-gray-200 text-sm block italic">Fallback Protocol</label>
                            <div class="grid grid-cols-1 gap-2">
                                @foreach(['manual' => 'MANUAL_OVERRIDE', 'copilot' => 'COPILOT_ASSISTANT'] as $value => $label)
                                <button type="button" wire:click="$set('fallbackMode', '{{ $value }}')"
                                    @class([
                                        'px-4 py-2 rounded-lg text-left text-[10px] font-bold font-mono transition-all border',
                                        'border-blue-500 bg-blue-500/10 text-blue-400 shadow-[0_0_15px_rgba(59,130,246,0.2)]' => $fallbackMode == $value,
                                        'border-gray-800 bg-gray-900/50 text-gray-600 hover:border-gray-700' => $fallbackMode != $value,
                                    ])>
                                    {{ $label }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- AI Model Selector --}}
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest">AI Engine Model</label>
                                <button type="button" wire:click="refreshModels"
                                    class="text-[9px] text-blue-500 hover:text-blue-400 font-mono uppercase tracking-wider flex items-center gap-1 transition-colors">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                    Refresh
                                </button>
                            </div>
                            <div class="relative">
                                <select wire:model="selectedModel"
                                    class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-blue-100 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-all font-mono appearance-none pr-10 cursor-pointer">
                                    @forelse($availableModels as $model)
                                        <option value="{{ $model['id'] }}" {{ $selectedModel === $model['id'] ? 'selected' : '' }}>
                                            {{ $model['displayName'] }} ({{ $model['provider'] }})
                                        </option>
                                    @empty
                                        <option value="{{ $selectedModel }}">{{ $selectedModel }}</option>
                                    @endforelse
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-500">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </div>
                            </div>
                            @if(!empty($selectedModel))
                                <p class="text-[9px] text-gray-600 font-mono">Active: {{ $selectedModel }}</p>
                            @endif
                        </div>

                        {{-- AI Persona Selector --}}
                        <div class="space-y-2">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest">AI Persona</label>
                            <div class="relative">
                                <select wire:model="aiPersona"
                                    class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-purple-100 focus:border-purple-500 focus:ring-1 focus:ring-purple-500 outline-none transition-all font-mono appearance-none pr-10 cursor-pointer">
                                    @foreach($availablePersonas as $key => $description)
                                        <option value="{{ $key }}" {{ $aiPersona === $key ? 'selected' : '' }}>
                                            {{ $description }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-500">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </div>
                            </div>
                            @if($aiPersona)
                                <p class="text-[9px] text-gray-600 font-mono">Active: {{ $aiPersona }}</p>
                            @endif
                        </div>

                        {{-- Admin Phone --}}
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">Admin Alert Phone</label>
                            <input type="text" wire:model="adminPhone" placeholder="0155..."
                                class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-yellow-100 focus:border-yellow-500 focus:ring-1 focus:ring-yellow-500 outline-none transition-all placeholder:text-gray-700 font-mono">
                            <p class="text-[9px] text-gray-600 mt-1">Receives Copilot/Gatekeeper permission requests.</p>
                        </div>
                    </div>
                </div>

                {{-- Sensitivity --}}
                <div class="nexus-border bg-[#161b22] p-6 rounded-2xl relative overflow-hidden group">
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-5 flex items-center gap-2">
                        <span class="w-1 h-3 bg-purple-500 rounded-full"></span>
                        Response Sensitivity
                    </h3>
                    <div class="space-y-4">
                        @foreach(['low' => 'FRIENDLY_VIBE', 'medium' => 'BALANCED_PROFESSIONAL', 'high' => 'STRICT_FACTUAL'] as $value => $label)
                        <label class="flex items-center gap-3 cursor-pointer group/item">
                            <input type="radio" wire:model="globalSensitivity" value="{{ $value }}" class="sr-only peer">
                            <div class="w-4 h-4 rounded-full border-2 border-gray-800 flex items-center justify-center peer-checked:border-purple-500 transition-colors">
                                <div class="w-2 h-2 rounded-full bg-purple-500 scale-0 peer-checked:scale-100 transition-transform"></div>
                            </div>
                            <span class="text-[10px] font-bold font-mono text-gray-600 group-hover/item:text-gray-400 transition-colors peer-checked:text-purple-400">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right Column --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- System Prompt --}}
                <div class="nexus-border bg-[#161b22] p-8 rounded-2xl relative overflow-hidden group">
                    <div class="absolute -top-24 -right-24 w-64 h-64 bg-blue-500/5 rounded-full blur-3xl"></div>
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-1 h-3 bg-blue-500 rounded-full"></span>
                            Neural Core Personality (System Prompt)
                        </h3>
                        <span class="text-[9px] font-mono text-gray-600 bg-gray-900 px-2 py-1 rounded">TOKEN_EFFICIENT_V4</span>
                    </div>
                    <div class="relative">
                        <div class="absolute top-3 left-3 text-blue-500/30 font-mono text-xs select-none">SYSTEM ></div>
                        <textarea wire:model="systemPrompt" rows="10"
                            class="w-full bg-[#0d1117] border border-gray-800 rounded-xl p-6 pl-20 text-sm text-gray-300 focus:outline-none focus:border-blue-500/50 focus:ring-1 focus:ring-blue-500/20 font-mono leading-relaxed transition-all"
                            placeholder="INITIALIZE_PERSONALITY_PARAMETERS..."></textarea>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex justify-end gap-4">
                    <button type="reset" class="px-8 py-4 rounded-xl font-bold text-[10px] font-mono text-gray-500 hover:text-gray-300 transition-colors uppercase tracking-widest">
                        Discard Changes
                    </button>
                    <button type="submit" class="relative group/btn nexus-gradient px-12 py-4 rounded-xl font-black text-[12px] text-white shadow-2xl shadow-blue-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all uppercase tracking-widest overflow-hidden italic">
                        <span class="relative z-10 flex items-center gap-2">
                            Sync Core Parameters
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </span>
                        <div class="absolute inset-0 bg-white/20 translate-x-[-100%] group-hover/btn:translate-x-[100%] transition-transform duration-500"></div>
                    </button>
                </div>
            </div>
        </div>

        {{-- AI Model Hub: Provider Management --}}
        <div class="nexus-border bg-[#161b22] p-6 rounded-2xl">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-1 h-4 bg-blue-500 rounded-full"></span>
                        AI Model Hub — Provider Registry
                        <span class="text-[9px] font-mono text-blue-500/60 bg-blue-500/10 px-2 py-0.5 rounded ml-1">{{ $providers->count() }} PROVIDERS</span>
                    </h3>
                    <p class="text-[10px] text-gray-600 font-mono mt-1">Multi-provider orchestration with automatic fallback chains. Manage API keys per provider.</p>
                </div>
                <button type="button" wire:click="syncModels" 
                    class="px-4 py-2 bg-blue-500/10 border border-blue-500/30 text-blue-400 text-[10px] font-bold font-mono rounded-lg hover:bg-blue-500/20 transition-colors flex items-center gap-2">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    Sync All Models
                </button>
            </div>

            {{-- Provider Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($providers as $provider)
                <div class="bg-[#0d1117] border border-gray-800 rounded-xl p-4 hover:border-blue-500/50 transition-colors">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h4 class="text-sm font-bold text-white">{{ $provider->name }}</h4>
                            <p class="text-[9px] text-gray-500 font-mono">{{ $provider->slug }}</p>
                        </div>
                        <span class="px-2 py-1 text-[8px] font-bold uppercase rounded {{ $provider->is_active ? 'bg-green-500/20 text-green-400' : 'bg-gray-800 text-gray-600' }}">
                            {{ $provider->is_active ? 'Active' : 'Disabled' }}
                        </span>
                    </div>
                    <div class="space-y-2 text-[10px] font-mono">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Models:</span>
                            <span class="text-blue-400">{{ $provider->models->count() }} registered</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">API Keys:</span>
                            <span class="text-pink-400">{{ $provider->apiKeys->count() }} configured</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Active Keys:</span>
                            <span class="text-green-400">{{ $provider->apiKeys->where('is_active', true)->where('cooldown_until', '<=', now())->count() }} ready</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- API Key Management --}}
        <div class="nexus-border bg-[#161b22] p-6 rounded-2xl">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-1 h-4 bg-pink-500 rounded-full"></span>
                        API Key Vault
                        <span class="text-[9px] font-mono text-pink-500/60 bg-pink-500/10 px-2 py-0.5 rounded ml-1">{{ $keys->count() }} KEYS</span>
                    </h3>
                    <p class="text-[10px] text-gray-600 font-mono mt-1">Keys are encrypted at rest. Multi-key rotation with automatic cooldown on rate-limit (1h) or auth errors (permanent).</p>
                </div>
            </div>

            {{-- Key Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-800">
                            <th class="text-left py-3 px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Provider</th>
                            <th class="text-left py-3 px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Slot</th>
                            <th class="text-left py-3 px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="text-left py-3 px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Cooldown Until</th>
                            <th class="text-left py-3 px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Usage</th>
                            <th class="text-left py-3 px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Last Used</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($keys as $key)
                        <tr class="border-b border-gray-800/50 hover:bg-gray-900/30 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-gray-300 font-mono text-xs">{{ $key->provider->name }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 bg-gray-800 text-gray-300 rounded text-[9px] font-mono">#{{ $key->slot }}</span>
                            </td>
                            <td class="py-3 px-4">
                                @if($key->is_active && !$key->cooldown_until)
                                    <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-[8px] font-bold uppercase">Active</span>
                                @elseif($key->cooldown_until && $key->cooldown_until > now())
                                    <span class="px-2 py-1 bg-orange-500/20 text-orange-400 rounded text-[8px] font-bold uppercase animate-pulse">Cooldown</span>
                                @elseif(!$key->is_active)
                                    <span class="px-2 py-1 bg-gray-800 text-gray-600 rounded text-[8px] font-bold uppercase">Disabled</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-[9px] font-mono {{ $key->cooldown_until && $key->cooldown_until > now() ? 'text-orange-400' : 'text-gray-600' }}">
                                    {{ $key->cooldown_until && $key->cooldown_until > now() ? $key->cooldown_until->diffForHumans() : '—' }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-[9px] font-mono text-gray-400">{{ number_format($key->usage_count) }} calls</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-[9px] font-mono text-gray-600">{{ $key->last_used_at ? $key->last_used_at->diffForHumans() : 'Never' }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-500 text-sm font-mono">No API keys configured. Add keys via the AI Model Hub management interface.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </form>
</div>