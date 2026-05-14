<div 
    x-data="{ show: @entangle('isOpen') }"
    x-show="show"
    x-on:keydown.escape.window="show = false"
    class="fixed inset-0 z-[1000] overflow-y-auto"
    style="display: none;"
>
    <!-- Backdrop -->
    <div 
        x-show="show"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-[#02040a]/80 backdrop-blur-md transition-opacity"
        @click="show = false"
    ></div>

    <!-- Modal Content -->
    <div class="flex min-h-full items-center justify-center p-4">
        <div 
            x-show="show"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-[#0d1117] border border-purple-500/30 shadow-[0_0_50px_rgba(168,85,247,0.15)] transition-all"
        >
            <!-- Neon Top Border -->
            <div class="h-1 bg-gradient-to-r from-purple-600 via-blue-500 to-purple-600"></div>

            <div class="p-6">
                <!-- Header -->
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-white flex items-center gap-2">
                        @if($action === 'add-contact')
                            <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                            Quick Add Contact
                        @elseif($action === 'send-message')
                            <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            Send Quick Message
                        @elseif($action === 'add-ai-rule')
                            <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            Global AI Rule
                        @elseif($action === 'spawn-task')
                            <svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            Spawn Agent Task
                        @elseif($action === 'add-note')
                            <svg class="w-6 h-6 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Add Contact Note
                        @elseif($action === 'gatekeeper-approval')
                            <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            Gatekeeper Approval
                        @elseif($action === 'schedule-message')
                            <svg class="w-6 h-6 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Schedule Message
                        @elseif($action === 'log-error')
                            <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Quick Log Error
                        @elseif($action === 'ai-consult')
                            <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15c1.66 0 2.99-1.368 2.99-3 0-1.631-1.33-2.96-2.99-2.96m4.343.003c-1.133 0-2.056-.907-2.056-2.024 0-1.117.923-2.024 2.056-2.024"/></svg>
                            Quick AI Consult
                        @endif
                    </h3>
                    <button @click="show = false" class="text-gray-500 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Forms -->
                <form wire:submit.prevent="{{ Str::camel(str_replace('-', ' ', $action)) }}">
                    
                    @if($action === 'add-contact')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Contact Name</label>
                                <input wire:model="contact_name" type="text" placeholder="John Doe" class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-blue-500 transition-colors">
                                @error('contact_name') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Phone Number</label>
                                <input wire:model="contact_phone" type="text" placeholder="+1234567890" class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-blue-500 transition-colors">
                                @error('contact_phone') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                    @elseif($action === 'send-message' || $action === 'add-note' || $action === 'schedule-message')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Select Contact</label>
                                <select wire:model="selected_contact_id" class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-blue-500 transition-colors">
                                    <option value="">-- Choose Nexus Target --</option>
                                    @foreach($contacts as $contact)
                                        <option value="{{ $contact->id }}">{{ $contact->name }} ({{ $contact->phone_number }})</option>
                                    @endforeach
                                </select>
                                @error('selected_contact_id') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>

                            @if($action === 'send-message' || $action === 'schedule-message')
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Message Content</label>
                                    <textarea wire:model="message_text" rows="4" placeholder="Initialize uplink transmission..." class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-blue-500 transition-colors resize-none"></textarea>
                                    @error('message_text') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                                </div>
                            @endif

                            @if($action === 'add-note')
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Observation Note</label>
                                    <textarea wire:model="note_body" rows="4" placeholder="Log strategic intelligence..." class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-blue-500 transition-colors resize-none"></textarea>
                                    @error('note_body') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                                </div>
                            @endif

                            @if($action === 'schedule-message')
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Delay (Minutes)</label>
                                    <input wire:model="schedule_delay" type="number" class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-blue-500 transition-colors">
                                    @error('schedule_delay') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                                </div>
                            @endif
                        </div>

                    @elseif($action === 'add-ai-rule')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Neural Rule Content</label>
                                <textarea wire:model="ai_rule_content" rows="4" placeholder="Inject logic into Pinecone memory..." class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-purple-500 transition-colors resize-none"></textarea>
                                @error('ai_rule_content') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Priority (0-100)</label>
                                <input wire:model="ai_rule_priority" type="number" class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-purple-500 transition-colors">
                            </div>
                        </div>

                    @elseif($action === 'spawn-task')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Mission Title</label>
                                <input wire:model="task_title" type="text" placeholder="Operation: Data Recovery" class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-amber-500 transition-colors">
                                @error('task_title') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Mission Description</label>
                                <textarea wire:model="task_description" rows="4" placeholder="Define agent objectives..." class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-amber-500 transition-colors resize-none"></textarea>
                                @error('task_description') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                    @elseif($action === 'gatekeeper-approval')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Clearance Details</label>
                                <textarea wire:model="approval_details" rows="6" placeholder="Specify security override parameters..." class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-red-500 transition-colors resize-none"></textarea>
                                @error('approval_details') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-lg">
                                <p class="text-[10px] text-red-400 font-bold uppercase tracking-widest">Warning</p>
                                <p class="text-xs text-red-300 mt-1">Drafting a security override requires high-level administrative clearance. Proceed with caution.</p>
                            </div>
                        </div>

                    @elseif($action === 'log-error')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Error Title</label>
                                <input wire:model="error_title" type="text" placeholder="Database connection failed" class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-red-500 transition-colors">
                                @error('error_title') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Error Description</label>
                                <textarea wire:model="error_description" rows="6" placeholder="Detailed error message and stack trace..." class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-red-500 transition-colors resize-none"></textarea>
                                @error('error_description') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                    @elseif($action === 'ai-consult')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">AI Prompt</label>
                                <textarea wire:model="ai_consult_prompt" rows="4" placeholder="Ask the AI model anything..." class="w-full bg-[#161b22] border border-gray-800 rounded-lg px-4 py-2 text-white focus:outline-none focus:border-blue-500 transition-colors resize-none"></textarea>
                                @error('ai_consult_prompt') <span class="text-xs text-red-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @if(!empty($ai_consult_response))
                            <div class="mt-4 p-4 bg-blue-900/50 rounded-lg border border-blue-500/30">
                                <label class="block text-[10px] font-bold text-blue-400 uppercase tracking-widest mb-2">AI Response</label>
                                <div class="text-blue-300 whitespace-pre-wrap">{{ $ai_consult_response }}</div>
                            </div>
                        @endif

                    @else
                        <div class="text-center py-8 text-gray-500">
                            Select an action to begin...
                        </div>
                    @endif

                    <!-- Footer Actions -->
                    <div class="mt-8 flex items-center justify-end gap-3">
                        <button type="button" @click="show = false" class="px-6 py-2 rounded-lg text-sm font-bold text-gray-400 hover:text-white hover:bg-gray-800 transition-all">
                            ABORT
                        </button>
                        <button type="submit" class="px-6 py-2 rounded-lg text-sm font-bold text-white bg-gradient-to-r from-purple-600 to-blue-600 hover:from-purple-500 hover:to-blue-500 shadow-lg shadow-purple-500/20 transition-all">
                            EXECUTE ACTION
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>