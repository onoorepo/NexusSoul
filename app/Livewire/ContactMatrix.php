<?php

namespace App\Livewire;

use App\Livewire\Traits\TracksActionProgress;
use App\Models\Contact;
use Livewire\Component;

class ContactMatrix extends Component
{
    use TracksActionProgress;

    public $search = '';
    public $filterTag = '';
    public $filterMode = '';
    public $filterStatus = 'all';
    public $editingContactId = null;
    public $editingField = null;
    public $editingValue = '';

    public $editingContact = null;
    public $isEditModalOpen = false;

    public $name;
    public $email;
    public $sensitivity_level;
    public $engagement_mode;

    protected $rules = [
        'name' => 'nullable|string|max:255',
        'email' => 'nullable|email|max:255',
        'sensitivity_level' => 'required|in:low,medium,high',
        'engagement_mode' => 'required|in:auto,manual,copilot,gatekeeper',
    ];

    public function startInlineEdit($id, $field, $value)
    {
        $this->editingContactId = $id;
        $this->editingField = $field;
        $this->editingValue = $value;
    }

    public function saveInlineEdit()
    {
        if ($this->editingContactId && $this->editingField) {
            $actionId = $this->startAction('query', 'Updating field...', 2.0);
            
            $contact = Contact::findOrFail($this->editingContactId);
            $contact->update([$this->editingField => $this->editingValue]);
            
            $this->cancelInlineEdit();
            $this->completeAction($actionId);
            session()->flash('message', 'Field updated successfully.');
        }
    }

    public function cancelInlineEdit()
    {
        $this->editingContactId = null;
        $this->editingField = null;
        $this->editingValue = '';
    }

    public function editContact($id)
    {
        $this->editingContact = Contact::findOrFail($id);
        $this->name = $this->editingContact->name;
        $this->email = $this->editingContact->email;
        $this->sensitivity_level = $this->editingContact->sensitivity_level;
        $this->engagement_mode = $this->editingContact->engagement_mode;
        $this->isEditModalOpen = true;
    }

    public function updateContact()
    {
        $this->validate();

        if ($this->editingContact) {
            $actionId = $this->startAction('query', 'Updating contact...', 3.0);
            
            $this->editingContact->update([
                'name' => $this->name,
                'email' => $this->email,
                'sensitivity_level' => $this->sensitivity_level,
                'engagement_mode' => $this->engagement_mode,
            ]);

            $this->editingContact->conversations()
                ->where('status', 'active')
                ->update(['current_mode' => $this->engagement_mode]);

            $this->isEditModalOpen = false;
            $this->editingContact = null;
            
            $this->completeAction($actionId);
            session()->flash('message', 'Contact updated successfully.');
        }
    }

    public function deleteContact($id)
    {
        $actionId = $this->startAction('query', 'Deleting contact...', 2.0);
        Contact::destroy($id);
        $this->completeAction($actionId);
        session()->flash('message', 'Contact deleted successfully.');
    }

    public function updateMode($contactId, $mode)
    {
        $actionId = $this->startAction('query', 'Updating mode...', 2.0);
        
        $contact = Contact::findOrFail($contactId);
        $contact->update(['engagement_mode' => $mode]);

        $contact->conversations()
            ->where('status', 'active')
            ->update(['current_mode' => $mode]);

        $this->completeAction($actionId);
        session()->flash('message', 'Mode updated for ' . ($contact->name ?: $contact->phone_number));
    }

    public function render()
    {
        $query = Contact::query()
            ->with('tags')
            ->withCount(['conversations', 'notes', 'messages']);

        if ($this->search) {
            $query->where(function($q) {
                $q->where('phone_number', 'like', '%' . $this->search . '%')
                  ->orWhere('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhere('whatsapp_id', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterTag) {
            $query->whereHas('tags', function($q) {
                $q->where('tag_name', $this->filterTag);
            });
        }

        if ($this->filterMode) {
            $query->where('engagement_mode', $this->filterMode);
        }

        // Apply status filter for pinned/unread/all
        if ($this->filterStatus === 'pinned') {
            $query->whereHas('conversations', function($q) {
                $q->where('is_pinned', true);
            });
        } elseif ($this->filterStatus === 'unread') {
            $query->whereHas('conversations', function($q) {
                $q->where('unread_count', '>', 0);
            });
        }

        $contacts = $query->latest()->get();

        return view('livewire.contact-matrix', [
            'contacts' => $contacts,
            'allTags' => \App\Models\ContactTag::distinct()->pluck('tag_name')
        ]);
    }
}
