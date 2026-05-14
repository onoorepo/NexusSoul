<div class="space-y-8">
    <div class="flex items-center justify-between border-b border-gray-800 pb-4">
        <h2 class="text-2xl font-black text-white italic uppercase tracking-tighter flex items-center gap-3">
            <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            Vector Memory Manager
        </h2>
    </div>

    @if (session()->has('message'))
        <div class="p-4 bg-green-500/10 border border-green-500/30 rounded-xl text-green-400 text-sm font-bold flex items-center gap-2 animate-pulse">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            {{ session('message') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="p-4 bg-red-500/10 border border-red-500/30 rounded-xl text-red-400 text-sm font-bold flex items-center gap-2 animate-pulse">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-[#161b22] border border-gray-800 rounded-xl p-6 relative overflow-hidden">
        <div class="absolute -right-20 -top-20 w-64 h-64 bg-green-500/5 rounded-full blur-3xl"></div>
        
        <form wire:submit.prevent="saveMemory" class="space-y-6 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5 ml-1">Entity Type</label>
                    <select wire:model.live="entityType" class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-blue-100 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-all font-mono">
                        <option value="global_rule">Global Rule (Applies to all interactions)</option>
                        <option value="contact">Specific Contact (Applies to one contact)</option>
                    </select>
                </div>
                
                @if($entityType === 'contact')
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5 ml-1">Select Contact</label>
                    <select wire:model="contactId" class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-blue-100 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-all font-mono">
                        <option value="">-- Choose Contact --</option>
                        @foreach($contacts as $contact)
                            <option value="{{ $contact->id }}">{{ $contact->name }} ({{ $contact->phone_number }})</option>
                        @endforeach
                    </select>
                    @error('contactId') <span class="text-red-500 text-[10px] font-mono">{{ $message }}</span> @enderror
                </div>
                @endif
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5 ml-1">Memory Content / Rule</label>
                <textarea wire:model="content" rows="4" placeholder="Enter the fact, rule, or memory you want the AI to remember..."
                    class="w-full bg-[#0d1117] border border-gray-800 rounded-lg px-4 py-3 text-sm text-gray-300 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-all placeholder:text-gray-700 font-mono"></textarea>
                @error('content') <span class="text-red-500 text-[10px] font-mono">{{ $message }}</span> @enderror
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-green-600 hover:bg-green-500 text-white px-8 py-3 rounded-lg font-black text-sm flex items-center gap-2 transition-all shadow-lg shadow-green-600/20 active:scale-95" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveMemory">UPSERT TO PINECONE</span>
                    <span wire:loading wire:target="saveMemory">GENERATING EMBEDDINGS...</span>
                    <svg wire:loading.remove wire:target="saveMemory" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                </button>
            </div>
        </form>
    </div>
</div>