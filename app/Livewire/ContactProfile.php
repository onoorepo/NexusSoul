<?php

namespace App\Livewire;

use App\Models\Contact;
use App\Models\ContactRule;
use App\Models\ContactNote;
use App\Services\ContactHubService;
use Livewire\Component;

class ContactProfile extends Component
{
    public $contactId;
    public $newRule = '';
    public $newNote = '';
    public $newMemory = '';
    public $activeTab = 'memories';
    
    // Inline editing states
    public $editingField = null;
    public $editingValue = '';

    // Custom Extension addition
    public $newExtKey = '';
    public $newExtValue = '';
    public $isAddingExtension = false;

    public function mount($id)
    {
        $this->contactId = $id;
    }

    public function startEditing($field, $value)
    {
        $this->editingField = $field;
        $this->editingValue = $value;
    }

    public function saveEdit()
    {
        if (!$this->editingField) {
            return;
        }

        $service = app(ContactHubService::class);

        // Map Blade field keys -> DB column keys
        $fieldMap = [
            'phone_number' => 'phone_number',
            'whatsapp_id'  => 'whatsapp_id',
            // keep as-is for common fields
            'name'         => 'name',
            'email'        => 'email',
        ];

        if (in_array($this->editingField, ['tone', 'sentiment'], true)) {
            $contact = Contact::findOrFail($this->contactId);
            $traits = $contact->character_traits ?? [];
            $traits[$this->editingField] = $this->editingValue;
            $contact->update(['character_traits' => $traits]);
        } else {
            $dbKey = $fieldMap[$this->editingField] ?? $this->editingField;
            $service->updateAttribute($this->contactId, $dbKey, $this->editingValue);
        }

        $this->editingField = null;
        $this->editingValue = '';
        session()->flash('message', 'Profile updated.');
    }


    public function cancelEdit()
    {
        $this->editingField = null;
        $this->editingValue = '';
    }

    public function setEngagementMode(string $mode)
    {
        $service = app(ContactHubService::class);
        $service->updateAttribute($this->contactId, 'engagement_mode', $mode);
        
        // Also update active conversations
        $contact = Contact::findOrFail($this->contactId);
        $contact->conversations()
            ->where('status', 'active')
            ->update(['current_mode' => $mode]);

        session()->flash('message', "Engagement mode set to {$mode}");
    }

    public function addExtension()
    {
        $this->validate([
            'newExtKey' => 'required|string|max:50',
            'newExtValue' => 'required|string|max:255',
        ]);

        $contact = Contact::findOrFail($this->contactId);
        $contact->customFields()->create([
            'field_key' => $this->newExtKey,
            'field_value' => $this->newExtValue,
        ]);

        $this->newExtKey = '';
        $this->newExtValue = '';
        $this->isAddingExtension = false;
        session()->flash('message', 'Extension added.');
    }

    public function forgetMemory(string $memoryId)
    {
        $service = app(ContactHubService::class);
        $service->forgetMemory($memoryId);
    }

    public function memorize()
    {
        $service = app(ContactHubService::class);
        $this->validate(['newMemory' => 'required|min:5']);
        $service->upsertMemory($this->contactId, $this->newMemory, ['type' => 'manual_injection']);
        $this->newMemory = '';
    }

    public function addRule()
    {
        $service = app(ContactHubService::class);
        $this->validate(['newRule' => 'required|min:3']);
        $service->appendRule($this->contactId, $this->newRule);
        $this->newRule = '';
    }

    public function toggleRule(int $ruleId)
    {
        $service = app(ContactHubService::class);
        $service->toggleRule($ruleId);
    }

    public function updateRulePriority(int $ruleId, int $priority)
    {
        $service = app(ContactHubService::class);
        $service->updateRulePriority($ruleId, $priority);
    }

    public function addNote()
    {
        $service = app(ContactHubService::class);
        $this->validate(['newNote' => 'required|min:3']);
        $service->appendNote($this->contactId, $this->newNote);
        $this->newNote = '';
    }

    public function render()
    {
        $service = app(ContactHubService::class);
        return view('livewire.contact-profile', [
            'profile' => $service->getCompleteProfile($this->contactId)
        ])->layout('livewire.layouts.app');
    }
}
