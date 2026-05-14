<div class="space-y-8 animate-fade-in" wire:poll.10s>
    @if (session()->has('message'))
        <div class="fixed top-8 right-8 z-[100] bg-blue-600 text-white px-6 py-4 rounded-2xl shadow-2xl border border-white/20 animate-bounce italic font-black uppercase tracking-widest text-xs">
            {{ session('message') }}
        </div>
    @endif

    @php 
        $contact = $profile['info'];
        $stats = [
            'Memories' => count($profile['memories']),
            'Rules' => $profile['rules']->count(),
            'Notes' => $profile['notes']->count(),
            'Tasks' => $profile['tasks']->count(),
        ];
    @endphp
    
    <!-- PREMIUM HEADER -->
    <div class="relative group">
        <div class="absolute -inset-1 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 rounded-2xl blur opacity-25 group-hover:opacity-50 transition duration-1000"></div>
        <div class="relative nexus-border bg-[#161b22]/80 backdrop-blur-xl p-8 rounded-2xl overflow-hidden border border-white/5">
            
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-8">
                <!-- Identity Section -->
                <div class="flex items-center gap-8">
                    <div class="relative">
                        <div class="w-24 h-24 rounded-3xl bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-4xl font-black text-white shadow-2xl border border-white/20 italic transform -rotate-3 hover:rotate-0 transition-transform duration-500">
                            {{ substr($contact->name ?? '?', 0, 1) }}
                        </div>
                        <div class="absolute -bottom-2 -right-2 px-3 py-1 bg-green-500 rounded-full border-4 border-[#161b22] text-[10px] font-black text-white uppercase tracking-widest animate-pulse">
                            Online
                        </div>
                    </div>
                    
                    <div class="flex-1">
                        <div class="flex items-center gap-4 mb-1">
                            @if($editingField === 'name')
                                <input 
                                    wire:model="editingValue" 
                                    wire:keydown.enter="saveEdit" 
                                    wire:keydown.escape="cancelEdit"
                                    type="text" 
                                    class="bg-[#0d1117] border border-blue-500/50 rounded-xl px-4 py-2 text-2xl font-black text-white italic uppercase tracking-tighter outline-none"
                                    autoFocus
                                >
                            @else
                                <h1 class="text-4xl font-black text-white italic uppercase tracking-tighter leading-none">
                                    {{ $contact->name ?? 'Unknown Entity' }}
                                </h1>
                                <button wire:click="startEditing('name', '{{ $contact->name }}')" class="p-1 hover:text-blue-400 text-gray-600 transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                            @endif
                        </div>
                        
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="flex items-center gap-2 px-3 py-1 bg-blue-500/10 border border-blue-500/20 rounded-lg group/phone">
                                <span class="text-blue-400 font-mono text-xs tracking-widest">{{ $contact->phone_number }}</span>
                                <button wire:click="startEditing('phone_number', '{{ $contact->phone_number }}')" class="opacity-0 group-hover/phone:opacity-100 text-gray-600 hover:text-blue-400 transition-all">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                            </div>
                            <div class="flex items-center gap-2 px-3 py-1 bg-green-500/10 border border-green-500/20 rounded-lg group/whatsapp">
                                <span class="text-green-400 font-mono text-xs tracking-widest">WA: {{ $contact->whatsapp_number }}</span>
                                <button wire:click="startEditing('whatsapp_id', '{{ $contact->whatsapp_id }}')" class="opacity-0 group-hover/whatsapp:opacity-100 text-gray-600 hover:text-green-400 transition-all">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Engagement Switcher -->
                <div class="flex flex-col items-end gap-4">
                    <div class="flex bg-[#0d1117] p-1 rounded-xl border border-white/5 shadow-2xl">
                        @foreach(['auto', 'copilot', 'manual', 'gatekeeper'] as $mode)
                            <button 
                                wire:click="setEngagementMode('{{ $mode }}')"
                                @class([
                                    'px-6 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all duration-300',
                                    $contact->engagement_mode == $mode ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-gray-500 hover:text-gray-300'
                                ])
                            >
                                {{ $mode }}
                            </button>
                        @endforeach
                    </div>
                    
                    <div class="flex gap-8">
                        @foreach($stats as $label => $value)
                            <div class="text-center group/stat cursor-help">
                                <div class="text-lg font-black text-white italic leading-none group-hover/stat:text-blue-400 transition-colors">{{ $value }}</div>
                                <div class="text-[9px] text-gray-500 uppercase font-bold tracking-widest mt-1">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- LEFT COLUMN: INTELLIGENCE MATRIX -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Basic Info Card -->
            <div class="nexus-border bg-[#161b22] p-6 rounded-2xl border border-white/5">
                <h3 class="text-[10px] font-black text-blue-500 uppercase tracking-[0.3em] mb-6 flex items-center gap-3">
                    <span class="w-1.5 h-4 bg-blue-500 rounded-full"></span>
                    Identity Matrix
                </h3>
                
                <div class="space-y-4">
                    <div class="group/field">
                        <label class="text-[9px] font-bold text-gray-500 uppercase tracking-widest mb-1 block">Email Address</label>
                        <div class="flex justify-between items-center text-sm text-gray-300 font-medium bg-[#0d1117] p-3 rounded-xl border border-transparent group-hover/field:border-blue-500/30 transition-all italic relative">
                            @if($editingField === 'email')
                                <input 
                                    wire:model="editingValue" 
                                    wire:keydown.enter="saveEdit" 
                                    wire:keydown.escape="cancelEdit"
                                    type="email" 
                                    class="w-full bg-transparent border-none text-sm text-white italic outline-none"
                                    autoFocus
                                >
                            @else
                                <span>{{ $contact->email ?? 'Not linked' }}</span>
                                <button wire:click="startEditing('email', '{{ $contact->email }}')" class="p-1 hover:text-blue-400 text-gray-700 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="group/field">
                        <label class="text-[9px] font-bold text-gray-500 uppercase tracking-widest mb-1 block">Social Presence</label>
                        <div class="flex gap-2">
                            @foreach(['x', 'linkedin', 'instagram', 'facebook'] as $platform)
                                @php $handle = $contact->getSocialHandle($platform); @endphp
                                <div @class([
                                    'w-10 h-10 rounded-xl flex items-center justify-center border transition-all cursor-pointer',
                                    $handle ? 'bg-blue-500/10 border-blue-500/30 text-blue-400' : 'bg-gray-800/20 border-white/5 text-gray-700 hover:border-gray-700'
                                ]) title="{{ $handle ?? 'Not linked' }}">
                                    <span class="text-xs font-black uppercase">{{ substr($platform, 0, 1) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-4">
                        <div class="p-4 bg-purple-500/5 border border-purple-500/10 rounded-2xl group/tone">
                            <div class="flex justify-between items-center mb-2">
                                <div class="text-[8px] font-black text-purple-500 uppercase tracking-widest">Tone</div>
                                <button wire:click="startEditing('tone', '{{ $contact->getTrait('tone', 'Standard') }}')" class="opacity-0 group-hover/tone:opacity-100 text-gray-600 hover:text-purple-400 transition-all">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                            </div>
                            @if($editingField === 'tone')
                                <input 
                                    wire:model="editingValue" 
                                    wire:keydown.enter="saveEdit" 
                                    wire:keydown.escape="cancelEdit"
                                    type="text" 
                                    class="w-full bg-[#0d1117] border border-purple-500/30 rounded px-2 py-1 text-xs text-white italic outline-none"
                                    autoFocus
                                >
                            @else
                                <div class="text-sm text-white font-bold italic">{{ $contact->getTrait('tone', 'Standard') }}</div>
                            @endif
                        </div>
                        <div class="p-4 bg-pink-500/5 border border-pink-500/10 rounded-2xl group/sentiment">
                            <div class="flex justify-between items-center mb-2">
                                <div class="text-[8px] font-black text-pink-500 uppercase tracking-widest">Sentiment</div>
                                <button wire:click="startEditing('sentiment', '{{ $contact->getTrait('sentiment', 'Neutral') }}')" class="opacity-0 group-hover/sentiment:opacity-100 text-gray-600 hover:text-pink-400 transition-all">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                            </div>
                            @if($editingField === 'sentiment')
                                <input 
                                    wire:model="editingValue" 
                                    wire:keydown.enter="saveEdit" 
                                    wire:keydown.escape="cancelEdit"
                                    type="text" 
                                    class="w-full bg-[#0d1117] border border-pink-500/30 rounded px-2 py-1 text-xs text-white italic outline-none"
                                    autoFocus
                                >
                            @else
                                <div class="text-sm text-white font-bold italic">{{ $contact->getTrait('sentiment', 'Neutral') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dynamic Custom Fields -->
            <div class="nexus-border bg-[#161b22] p-6 rounded-2xl border border-white/5">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-[10px] font-black text-orange-500 uppercase tracking-[0.3em] flex items-center gap-3">
                        <span class="w-1.5 h-4 bg-orange-500 rounded-full"></span>
                        Custom Extensions
                    </h3>
                    <button wire:click="$toggle('isAddingExtension')" class="p-1 text-gray-600 hover:text-orange-500 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    </button>
                </div>
                
                @if($isAddingExtension)
                    <div class="mb-6 p-4 bg-[#0d1117] border border-orange-500/20 rounded-xl space-y-3">
                        <input wire:model="newExtKey" type="text" placeholder="Field Key (e.g. Job Title)" class="w-full bg-[#161b22] border border-white/5 rounded-lg px-3 py-2 text-[10px] text-white outline-none focus:border-orange-500/50 uppercase tracking-widest">
                        <input wire:model="newExtValue" type="text" placeholder="Value" class="w-full bg-[#161b22] border border-white/5 rounded-lg px-3 py-2 text-xs text-white outline-none focus:border-orange-500/50 italic">
                        <div class="flex gap-2">
                            <button wire:click="addExtension" class="flex-1 bg-orange-600 hover:bg-orange-700 text-white text-[9px] font-black uppercase tracking-widest py-2 rounded-lg transition-all italic">Add</button>
                            <button wire:click="$set('isAddingExtension', false)" class="flex-1 bg-gray-800 text-gray-500 text-[9px] font-black uppercase tracking-widest py-2 rounded-lg hover:text-white transition-all italic">Cancel</button>
                        </div>
                    </div>
                @endif
                
                <div class="space-y-3">
                    @foreach($profile['fields'] as $field)
                        <div class="flex justify-between items-center p-3 bg-[#0d1117] rounded-xl border border-white/5 group hover:border-orange-500/30 transition-all">
                            <span class="text-[9px] font-black text-gray-500 uppercase tracking-widest">{{ $field->field_key }}</span>
                            <span class="text-xs text-gray-300 font-bold italic">{{ $field->field_value }}</span>
                        </div>
                    @endforeach
                    @if($profile['fields']->isEmpty())
                        <div class="text-center py-6 border-2 border-dashed border-gray-800 rounded-2xl">
                            <span class="text-[10px] text-gray-600 font-bold uppercase tracking-widest">No custom data</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: ACTIVITY & MEMORY HUB -->
        <div class="lg:col-span-8 space-y-6">
            <div class="bg-[#161b22] rounded-2xl border border-white/5 overflow-hidden">
                <div class="flex gap-4 p-6 bg-[#0d1117]/50 border-b border-white/5">
                    <button wire:click="$set('activeTab', 'memories')" @class(['px-6 py-2 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all italic', $activeTab == 'memories' ? 'bg-blue-600 text-white' : 'text-gray-500 hover:text-gray-300'])>Neural Memories</button>
                    <button wire:click="$set('activeTab', 'rules')" @class(['px-6 py-2 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all italic', $activeTab == 'rules' ? 'bg-purple-600 text-white' : 'text-gray-500 hover:text-gray-300'])>Agent Rules</button>
                    <button wire:click="$set('activeTab', 'notes')" @class(['px-6 py-2 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all italic', $activeTab == 'notes' ? 'bg-orange-600 text-white' : 'text-gray-500 hover:text-gray-300'])>Admin Notes</button>
                    <button wire:click="$set('activeTab', 'missions')" @class(['px-6 py-2 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all italic', $activeTab == 'missions' ? 'bg-pink-600 text-white' : 'text-gray-500 hover:text-gray-300'])>Mission Logs</button>
                </div>

                <div class="p-6 min-h-[500px]">
                    @if($activeTab == 'memories')
                        <div wire:key="tab-memories" class="space-y-4">
                            <div class="p-6 bg-[#0d1117] border border-white/5 rounded-2xl mb-8">
                                <form wire:submit.prevent="memorize" class="flex gap-4">
                                    <div class="flex-1 space-y-1">
                                        <input type="text" wire:model="newMemory" placeholder="Inject new neural intelligence fact..." class="w-full bg-[#161b22] border border-white/5 rounded-xl px-6 py-3 text-sm text-white focus:border-blue-500 outline-none italic">
                                        @error('newMemory') <span class="text-[9px] text-red-500 font-bold uppercase italic">{{ $message }}</span> @enderror
                                    </div>
                                    <button type="submit" class="px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-black uppercase tracking-widest rounded-xl transition-all shadow-lg shadow-blue-500/20 italic h-fit">Inject Memory</button>
                                </form>
                            </div>
                            
                            <div class="flex gap-4 mb-6">
                                <input type="text" placeholder="Search neural memories..." class="flex-1 bg-[#0d1117] border border-white/5 rounded-xl px-6 py-3 text-sm text-white focus:border-blue-500 outline-none transition-all italic">
                            </div>

                            @forelse($profile['memories'] as $match)
                                <div wire:key="memory-{{ $match['id'] }}" class="group relative p-6 bg-[#0d1117] rounded-2xl border border-white/5 hover:border-blue-500/30 transition-all">
                                    <div class="absolute top-0 right-0 p-4 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <button 
                                            onclick="confirm('Forget this memory permanently?') || event.stopImmediatePropagation()"
                                            wire:click="forgetMemory('{{ $match['id'] }}')" 
                                            class="text-gray-600 hover:text-red-400"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                    <div class="flex justify-between items-start mb-3">
                                        <span class="text-[9px] bg-blue-500/10 text-blue-400 px-2 py-0.5 rounded-md uppercase font-black tracking-widest">{{ $match['metadata']['entity_type'] ?? 'General Memory' }}</span>
                                        <span class="text-[9px] text-gray-600 font-mono">{{ round(($match['score'] ?? 0) * 100, 1) }}% MATCH</span>
                                    </div>
                                    <p class="text-sm text-gray-300 leading-relaxed italic border-l-2 border-blue-500/20 pl-4">"{{ $match['metadata']['content'] ?? '...' }}"</p>
                                    <div class="mt-4 flex gap-4">
                                        <span class="text-[8px] text-gray-700 font-bold uppercase tracking-tighter">Sync: {{ \Carbon\Carbon::parse($match['metadata']['timestamp'] ?? now())->diffForHumans() }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-12 border-2 border-dashed border-gray-800 rounded-3xl">
                                    <span class="text-[10px] text-gray-600 font-black uppercase tracking-widest">No neural memories found</span>
                                </div>
                            @endforelse
                        </div>
                    @endif

                    @if($activeTab == 'rules')
                        <div wire:key="tab-rules" class="space-y-6">
                            <div class="p-6 bg-[#0d1117] border border-white/5 rounded-2xl">
                                <form wire:submit.prevent="addRule" class="flex gap-4">
                                    <div class="flex-1 space-y-1">
                                        <input type="text" wire:model="newRule" placeholder="Define behavior rule (e.g. 'Never mention prices')..." class="w-full bg-[#161b22] border border-white/5 rounded-xl px-6 py-3 text-sm text-white focus:border-purple-500 outline-none italic">
                                        @error('newRule') <span class="text-[9px] text-red-500 font-bold uppercase italic">{{ $message }}</span> @enderror
                                    </div>
                                    <button type="submit" class="px-8 py-3 bg-purple-600 hover:bg-purple-700 text-white text-[10px] font-black uppercase tracking-widest rounded-xl transition-all shadow-lg shadow-purple-500/20 italic h-fit">Inject Rule</button>
                                </form>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @forelse($profile['rules'] as $rule)
                                    <div wire:key="rule-{{ $rule->id }}" @class([
                                        'group flex items-start gap-4 p-5 rounded-2xl transition-all border',
                                        $rule->is_active ? 'bg-purple-500/5 border-purple-500/20 hover:border-purple-500/40' : 'bg-gray-900/50 border-white/5 grayscale opacity-60'
                                    ])>
                                        <div @class([
                                            'w-2 h-2 mt-2 rounded-full',
                                            $rule->is_active ? 'bg-purple-500 shadow-[0_0_12px_rgba(168,85,247,0.8)]' : 'bg-gray-700'
                                        ])></div>
                                        <div class="flex-1">
                                            <p @class(['text-sm leading-snug', $rule->is_active ? 'text-gray-300' : 'text-gray-600'])>{{ $rule->rule_content }}</p>
                                            <div class="mt-4 flex justify-between items-center">
                                                <div class="flex items-center gap-4">
                                                    <span class="text-[8px] text-purple-400 font-black uppercase tracking-widest">Prio</span>
                                                    <input 
                                                        type="number" 
                                                        value="{{ $rule->priority }}" 
                                                        wire:change="updateRulePriority({{ $rule->id }}, $event.target.value)"
                                                        class="w-12 bg-[#0d1117] border border-white/5 rounded px-2 py-0.5 text-[10px] text-white focus:border-purple-500 outline-none font-mono"
                                                    >
                                                </div>
                                                <button 
                                                    wire:click="toggleRule({{ $rule->id }})"
                                                    @class([
                                                        'text-[9px] font-black uppercase tracking-widest px-3 py-1 rounded-md transition-all',
                                                        $rule->is_active ? 'bg-purple-500/20 text-purple-400 hover:bg-purple-500/40' : 'bg-gray-800 text-gray-500 hover:bg-gray-700 hover:text-gray-300'
                                                    ])
                                                >
                                                    {{ $rule->is_active ? 'Active' : 'Offline' }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-2 text-center py-12 border-2 border-dashed border-gray-800 rounded-3xl">
                                        <span class="text-[10px] text-gray-600 font-black uppercase tracking-widest">No active rules defined</span>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    @if($activeTab == 'notes')
                        <div wire:key="tab-notes" class="space-y-6">
                            <div class="p-6 bg-[#0d1117] border border-white/5 rounded-2xl">
                                <form wire:submit.prevent="addNote" class="flex gap-4">
                                    <div class="flex-1 space-y-1">
                                        <input type="text" wire:model="newNote" placeholder="Add administrative intelligence log..." class="w-full bg-[#161b22] border border-white/5 rounded-xl px-6 py-3 text-sm text-white focus:border-orange-500 outline-none italic">
                                        @error('newNote') <span class="text-[9px] text-red-500 font-bold uppercase italic">{{ $message }}</span> @enderror
                                    </div>
                                    <button type="submit" class="px-8 py-3 bg-orange-600 hover:bg-orange-700 text-white text-[10px] font-black uppercase tracking-widest rounded-xl transition-all shadow-lg shadow-orange-500/20 italic h-fit">Log Note</button>
                                </form>
                            </div>
                            <div class="space-y-4">
                                @forelse($profile['notes'] as $note)
                                    <div wire:key="note-{{ $note->id }}" class="p-6 bg-[#0d1117] border border-white/5 rounded-2xl group hover:border-orange-500/20 transition-all">
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-[8px] text-gray-600 font-mono italic">{{ $note->created_at->diffForHumans() }}</span>
                                            <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                                <button class="text-gray-700 hover:text-orange-400"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg></button>
                                            </div>
                                        </div>
                                        <p class="text-sm text-gray-400 leading-relaxed">{{ $note->note_body }}</p>
                                    </div>
                                @empty
                                    <div class="text-center py-12 border-2 border-dashed border-gray-800 rounded-3xl">
                                        <span class="text-[10px] text-gray-600 font-black uppercase tracking-widest">No administrative notes recorded</span>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    @if($activeTab == 'missions')
                        <div wire:key="tab-missions" class="space-y-4">
                            @forelse($profile['tasks'] as $task)
                                <div wire:key="task-{{ $task->id }}" class="flex items-center justify-between p-6 bg-[#0d1117] rounded-2xl border border-white/5 hover:border-pink-500/30 transition-all">
                                    <div class="flex items-center gap-6">
                                        <div @class([
                                            'w-10 h-10 rounded-xl flex items-center justify-center text-lg',
                                            'bg-green-500/10 text-green-500' => $task->status == 'completed',
                                            'bg-yellow-500/10 text-yellow-500' => $task->status == 'processing',
                                            'bg-red-500/10 text-red-500' => $task->status == 'failed',
                                        ])>
                                            @if($task->status == 'completed') <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            @elseif($task->status == 'processing') <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                            @else <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            @endif
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-black text-white italic uppercase tracking-tighter">{{ $task->title }}</h4>
                                            <p class="text-[9px] text-gray-600 font-bold uppercase tracking-widest mt-1">Ref ID: NS-{{ str_pad($task->id, 5, '0', STR_PAD_LEFT) }}</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest mb-1">{{ $task->status }}</div>
                                        <div class="text-[8px] text-gray-700 font-mono">{{ $task->created_at->format('Y.m.d H:i') }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-12 border-2 border-dashed border-gray-800 rounded-3xl">
                                    <span class="text-[10px] text-gray-600 font-black uppercase tracking-widest">No mission history found</span>
                                </div>
                            @endforelse
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .nexus-border {
        position: relative;
    }
    .nexus-border::after {
        content: '';
        position: absolute;
        bottom: 0;
        right: 0;
        width: 15px;
        height: 15px;
        background: linear-gradient(135deg, transparent 50%, rgba(255,255,255,0.05) 50%);
        border-radius: 0 0 1rem 0;
    }
    .animate-fade-in {
        animation: fadeIn 0.5s ease-out;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
