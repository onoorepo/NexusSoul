<?php

namespace App\Livewire;

use Livewire\Component;
use App\Services\VectorService;
use App\Models\Contact;

class MemoryManager extends Component
{
    public $entityType = 'global_rule';
    public $contactId = null;
    public $content = '';
    
    public function saveMemory(VectorService $vectorService)
    {
        $this->validate([
            'content' => 'required|min:10',
            'contactId' => 'required_if:entityType,contact',
        ]);
        
        $vector = $vectorService->getEmbedding($this->content);
        if (empty($vector)) {
            session()->flash('error', 'Failed to generate embedding from Gemini. Check API Key or connectivity.');
            return;
        }
        
        $id = uniqid('mem_');
        $metadata = [
            'entity_type' => $this->entityType,
            'content' => $this->content,
            'created_at' => now()->toDateTimeString()
        ];
        
        if ($this->entityType === 'contact') {
            $metadata['contact_id'] = (int) $this->contactId;
        }
        
        $success = $vectorService->upsert($id, $vector, $metadata);
        
        if ($success) {
            session()->flash('message', 'Memory successfully uploaded to Pinecone Vector Database.');
            $this->content = '';
            
            // Log to System Monitor Event
            \App\Events\SystemLogEvent::dispatch("Knowledge Base updated: {$this->entityType}", 100);
        } else {
            session()->flash('error', 'Failed to save to Pinecone.');
        }
    }
    
    public function render()
    {
        return view('livewire.memory-manager', [
            'contacts' => Contact::all()
        ]);
    }
}
