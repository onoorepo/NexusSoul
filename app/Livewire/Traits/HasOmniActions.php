<?php

namespace App\Livewire\Traits;

trait HasOmniActions
{
    public $activeOmniModal = null;
    public $omniModalData = [];

    public function openOmniModal($action, $data = [])
    {
        $this->activeOmniModal = $action;
        $this->omniModalData = $data;
        $this->dispatch('open-omni-modal', action: $action, data: $data);
    }

    public function closeOmniModal()
    {
        $this->activeOmniModal = null;
        $this->omniModalData = [];
        $this->dispatch('close-omni-modal');
    }

    // Quick Action Triggers
    public function triggerQuickAddContact() { $this->openOmniModal('add-contact'); }
    public function triggerQuickSendMessage() { $this->openOmniModal('send-message'); }
    public function triggerQuickAddGlobalAiRule() { $this->openOmniModal('add-ai-rule'); }
    public function triggerSpawnAgentTask() { $this->openOmniModal('spawn-task'); }
    public function triggerQuickAddContactNote($contactId = null) { $this->openOmniModal('add-note', ['contact_id' => $contactId]); }
    public function triggerDraftGatekeeperApproval() { $this->openOmniModal('gatekeeper-approval'); }
    public function triggerQuickScheduleMessage() { $this->openOmniModal('schedule-message'); }
    public function triggerQuickLogError() { $this->openOmniModal('log-error'); }
    public function triggerQuickAIConsult() { $this->openOmniModal('ai-consult'); }
}
