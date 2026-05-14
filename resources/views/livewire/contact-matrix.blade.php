<div class="space-y-8 animate-fade-in" wire:poll.30s>
    
    <!-- HUB HEADER & FILTERS -->
    <div class="nexus-border bg-[#161b22]/80 backdrop-blur-xl p-8 rounded-2xl border border-white/5">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-8 mb-8">
            <div>
                <h1 class="text-4xl font-black text-white italic uppercase tracking-tighter leading-none mb-2">Contacts Hub</h1>
                <p class="text-xs text-gray-500 font-bold uppercase tracking-[0.2em]">Neural Intelligence & Matrix Control</p>
            </div>
            
            <div class="flex flex-wrap gap-4 w-full lg:w-auto">
                 <div class="relative flex-1 lg:flex-initial min-w-[300px]">
                     <label class="sr-only" for="contact-search">Search contacts</label>
                     <input id="contact-search" wire:model.live="search" type="text" placeholder="Search by name, phone, email..." class="w-full bg-[#0d1117] border border-white/10 rounded-xl px-12 py-4 text-sm text-white focus:border-blue-500 outline-none transition-all italic shadow-2xl" aria-label="Search contacts">
                     <svg class="absolute left-4 top-4 w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                 </div>
            </div>
        </div>

         <!-- FILTER CLOUD -->
         <div class="flex flex-wrap items-center gap-6 pt-6 border-t border-white/5">
             <div class="flex items-center gap-3">
                 <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Filter by Tag:</span>
                 <div class="flex flex-wrap gap-2">
                     <button wire:click="$set('filterTag', '')" @class(['px-4 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all', !$filterTag ? 'bg-blue-600 text-white' : 'bg-[#0d1117] text-gray-500 hover:text-gray-300 border border-white/5'])>All</button>
                     @foreach($allTags as $tag)
                         <button wire:click="$set('filterTag', '{{ $tag }}')" @class(['px-4 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all', $filterTag == $tag ? 'bg-blue-600 text-white' : 'bg-[#0d1117] text-gray-500 hover:text-gray-300 border border-white/5'])>{{ $tag }}</button>
                     @endforeach
                 </div>
             </div>

             <div class="h-4 w-px bg-white/10 hidden lg:block"></div>

             <div class="flex items-center gap-3">
                 <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Engagement:</span>
                 <select wire:model.live="filterMode" class="bg-[#0d1117] border border-white/10 rounded-lg px-4 py-1.5 text-[9px] font-black text-gray-400 uppercase tracking-widest outline-none focus:border-blue-500">
                     <option value="">All Modes</option>
                     <option value="auto">Auto</option>
                     <option value="copilot">Copilot</option>
                     <option value="manual">Manual</option>
                     <option value="gatekeeper">Gatekeeper</option>
                 </select>
             </div>

             <div class="h-4 w-px bg-white/10 hidden lg:block"></div>

             <div class="flex items-center gap-3">
                 <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Status:</span>
                 <button wire:click="$set('filterStatus', 'all')" @class(['px-4 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all', $filterStatus === 'all' ? 'bg-blue-600 text-white' : 'bg-[#0d1117] text-gray-500 hover:text-gray-300 border border-white/5'])>All</button>
                 <button wire:click="$set('filterStatus', 'pinned')" @class(['px-4 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all', $filterStatus === 'pinned' ? 'bg-blue-600 text-white' : 'bg-[#0d1117] text-gray-500 hover:text-gray-300 border border-white/5'])>Pinned</button>
                 <button wire:click="$set('filterStatus', 'unread')" @class(['px-4 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all', $filterStatus === 'unread' ? 'bg-blue-600 text-white' : 'bg-[#0d1117] text-gray-500 hover:text-gray-300 border border-white/5'])>Unread</button>
             </div>
         </div>
    </div>

    <!-- CONTACTS TABLE -->
    <div class="nexus-border bg-[#161b22]/40 backdrop-blur-sm rounded-2xl border border-white/5 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#0d1117]/50">
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest">ID</th>
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest">Identity</th>
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest">WhatsApp</th>
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest">Engagement</th>
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest text-center">Stats</th>
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest text-center">Notes</th>
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest">Intelligence Tags</th>
                    <th class="px-8 py-5 text-[10px] font-black text-gray-500 uppercase tracking-widest text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @foreach($contacts as $contact)
                    <tr class="group hover:bg-white/[0.02] transition-colors">
                        <td class="px-8 py-6">
                            <span class="text-[10px] font-mono text-gray-600">#{{ $contact->id }}</span>
                        </td>
                        <td class="px-8 py-6">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-purple-600 flex items-center justify-center text-sm font-black text-white italic border border-white/10 shadow-lg">
                                    {{ substr($contact->name ?? '?', 0, 1) }}
                                </div>
                                <div class="relative group/name">
                                    @if($editingContactId === $contact->id && $editingField === 'name')
                                        <input 
                                            wire:model="editingValue" 
                                            wire:keydown.enter="saveInlineEdit" 
                                            wire:keydown.escape="cancelInlineEdit"
                                            wire:blur="saveInlineEdit"
                                            type="text" 
                                            class="bg-[#0d1117] border border-blue-500/50 rounded px-2 py-1 text-sm text-white focus:outline-none italic"
                                            autoFocus
                                        >
                                    @else
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('contacts.profile', ['id' => $contact->id]) }}" class="text-sm font-black text-white uppercase tracking-tighter hover:text-blue-400 transition-colors block italic">{{ $contact->name ?? 'Unknown User' }}</a>
                                            <button wire:click="startInlineEdit({{ $contact->id }}, 'name', '{{ $contact->name }}')" class="opacity-0 group-hover/name:opacity-100 p-1 text-gray-600 hover:text-blue-400 transition-all">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                        </div>
                                    @endif
                                    <div class="flex items-center gap-3 mt-1">
                                        <span class="text-[10px] text-gray-500 font-mono tracking-widest">{{ $contact->phone_number }}</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <div class="relative group/whatsapp">
                                @if($editingContactId === $contact->id && $editingField === 'whatsapp_id')
                                    <input 
                                        wire:model="editingValue" 
                                        wire:keydown.enter="saveInlineEdit" 
                                        wire:keydown.escape="cancelInlineEdit"
                                        wire:blur="saveInlineEdit"
                                        type="text" 
                                        class="bg-[#0d1117] border border-blue-500/50 rounded px-2 py-1 text-[10px] text-white focus:outline-none font-mono"
                                        autoFocus
                                    >
                                @else
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] text-gray-400 font-mono tracking-widest">{{ $contact->whatsapp_number }}</span>
                                        <button wire:click="startInlineEdit({{ $contact->id }}, 'whatsapp_id', '{{ $contact->whatsapp_id }}')" class="opacity-0 group-hover/whatsapp:opacity-100 p-1 text-gray-600 hover:text-blue-400 transition-all">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <div class="flex items-center gap-3">
                                <select 
                                    wire:change="updateMode({{ $contact->id }}, $event.target.value)"
                                    @class([
                                        'bg-[#0d1117] border rounded-lg px-3 py-1 text-[9px] font-black uppercase tracking-widest outline-none transition-all',
                                        'border-green-500/30 text-green-400' => $contact->engagement_mode == 'auto',
                                        'border-blue-500/30 text-blue-400' => $contact->engagement_mode == 'copilot',
                                        'border-orange-500/30 text-orange-400' => $contact->engagement_mode == 'manual',
                                    ])
                                >
                                    <option value="auto" @selected($contact->engagement_mode == 'auto')>Auto</option>
                                    <option value="copilot" @selected($contact->engagement_mode == 'copilot')>Copilot</option>
                                    <option value="manual" @selected($contact->engagement_mode == 'manual')>Manual</option>
                                    <option value="gatekeeper" @selected($contact->engagement_mode == 'gatekeeper')>Gatekeeper</option>
                                </select>
                            </div>
                        </td>
                        <td class="px-8 py-6 text-center">
                            <div class="inline-flex flex-col items-center">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-black text-white italic">{{ $contact->conversations_count }}</span>
                                    <span class="text-[8px] text-gray-600 uppercase font-bold tracking-widest">Conv</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-black text-blue-400 italic">{{ $contact->messages_count }}</span>
                                    <span class="text-[8px] text-gray-600 uppercase font-bold tracking-widest">Msg</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-6 text-center">
                            <div class="inline-flex flex-col items-center">
                                <span class="text-xs font-black text-white italic">{{ $contact->notes_count }}</span>
                                <span class="text-[8px] text-gray-600 uppercase font-bold tracking-widest">Notes</span>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <div class="flex flex-wrap gap-2">
                                @foreach($contact->tags as $tag)
                                    <span class="px-3 py-1 rounded-md text-[8px] font-black uppercase tracking-widest border border-white/5" style="background-color: {{ $tag->color_code }}22; color: {{ $tag->color_code }}">
                                        {{ $tag->tag_name }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('contacts.profile', ['id' => $contact->id]) }}" class="p-2 bg-blue-500/10 text-blue-400 hover:bg-blue-500 hover:text-white rounded-lg transition-all" title="View Profile">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </a>
                                <button wire:click="editContact({{ $contact->id }})" class="p-2 bg-purple-500/10 text-purple-400 hover:bg-purple-500 hover:text-white rounded-lg transition-all" title="Quick Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button onclick="confirm('Destroy entity?') || event.stopImmediatePropagation()" wire:click="deleteContact({{ $contact->id }})" class="p-2 bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white rounded-lg transition-all" title="Delete">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- QUICK EDIT MODAL -->
    @if($isEditModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0d1117]/80 backdrop-blur-sm animate-fade-in">
            <div class="relative w-full max-w-lg bg-[#161b22] border border-white/10 rounded-2xl p-8 shadow-2xl">
                <div class="flex justify-between items-center mb-8">
                    <h2 class="text-2xl font-black text-white italic uppercase tracking-tighter">Edit Identity</h2>
                    <button wire:click="$set('isEditModalOpen', false)" class="text-gray-500 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <form wire:submit.prevent="updateContact" class="space-y-6">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Full Name</label>
                        <input wire:model="name" type="text" class="w-full bg-[#0d1117] border border-white/10 rounded-xl px-4 py-3 text-sm text-white focus:border-blue-500 outline-none transition-all italic">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Email Address</label>
                        <input wire:model="email" type="email" class="w-full bg-[#0d1117] border border-white/10 rounded-xl px-4 py-3 text-sm text-white focus:border-blue-500 outline-none transition-all italic">
                    </div>
                    <div class="grid grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Sensitivity</label>
                            <select wire:model="sensitivity_level" class="w-full bg-[#0d1117] border border-white/10 rounded-xl px-4 py-3 text-sm text-white focus:border-blue-500 outline-none transition-all italic">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Engagement</label>
                            <select wire:model="engagement_mode" class="w-full bg-[#0d1117] border border-white/10 rounded-xl px-4 py-3 text-sm text-white focus:border-blue-500 outline-none transition-all italic">
                                <option value="auto">Auto</option>
                                <option value="copilot">Copilot</option>
                                <option value="manual">Manual</option>
                                <option value="gatekeeper">Gatekeeper</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="pt-4 flex gap-4">
                        <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-black uppercase tracking-widest py-4 rounded-xl transition-all shadow-lg shadow-blue-500/20 italic">Update Profile</button>
                        <button type="button" wire:click="$set('isEditModalOpen', false)" class="flex-1 bg-gray-800 hover:bg-gray-700 text-gray-400 text-[10px] font-black uppercase tracking-widest py-4 rounded-xl transition-all italic">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
