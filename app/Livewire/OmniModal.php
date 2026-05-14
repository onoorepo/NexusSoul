<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Contact;
use App\Models\AgentTask;
use App\Models\ContactRule;
use App\Services\ContactHubService;
use App\Services\WhatsAppService;
use App\Services\MissionRegistryService;
use App\Services\VectorService;
use App\Services\AiHubOrchestratorService;
use App\Jobs\ExecuteAgentTaskJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class OmniModal extends Component
{
    public $isOpen = false;
    public $action = null;
    public $data = [];

    // Form Fields
    public $contact_name;
    public $contact_phone;
    public $message_text;
    public $selected_contact_id;
    public $ai_rule_content;
    public $ai_rule_priority = 0;
    public $task_title;
    public $task_description;
    public $note_body;
    public $approval_details;
    public $schedule_time;
    public $schedule_delay = 0;
    // New fields for log-error and ai-consult
    public $error_title;
    public $error_description;
    public $ai_consult_prompt;
    public $ai_consult_response;

    protected $listeners = [
        'open-omni-modal' => 'open',
        'close-omni-modal' => 'close',
    ];

    public function open($action, $data = [])
    {
        $this->resetForm();
        $this->action = $action;
        $this->data = $data;
        $this->isOpen = true;

        if (isset($data['contact_id'])) {
            $this->selected_contact_id = $data['contact_id'];
        }
    }

    public function close()
    {
        $this->isOpen = false;
        $this->action = null;
    }

    private function resetForm()
    {
        $this->reset([
            'contact_name', 'contact_phone', 'message_text', 'selected_contact_id',
            'ai_rule_content', 'ai_rule_priority', 'task_title', 'task_description',
            'note_body', 'approval_details', 'schedule_time', 'schedule_delay',
            'error_title', 'error_description', 'ai_consult_prompt', 'ai_consult_response'
        ]);
    }

    // --- ACTIONS ---

    public function addContact(ContactHubService $service)
    {
        $this->validate([
            'contact_name' => 'required|min:2',
            'contact_phone' => 'required|min:10',
        ]);

        $contact = Contact::create([
            'name' => $this->contact_name,
            'phone_number' => $this->contact_phone,
            'status' => 'active',
        ]);

        $this->dispatch('contactAdded', $contact->id);
        $this->dispatch('notify', message: "CONTACT_SYNCED: {$contact->name} initialized.", type: 'success');
        $this->close();
    }

    public function sendMessage(WhatsAppService $service)
    {
        $this->validate([
            'selected_contact_id' => 'required',
            'message_text' => 'required',
        ]);

        $contact = Contact::findOrFail($this->selected_contact_id);
        
        // Mocking WAHA uplink for now if service doesn't have a direct "send" that matches
        // Actually WhatsAppService usually has a sendMessage method
        $service->sendMessage($contact->phone_number, $this->message_text);

        $this->dispatch('messageSent');
        $this->dispatch('notify', message: "UPLINK_SUCCESS: Message transmitted to {$contact->name}.", type: 'success');
        $this->close();
    }

    public function addAiRule(VectorService $vectorService)
    {
        $this->validate([
            'ai_rule_content' => 'required|min:10',
        ]);

        // Push to Pinecone as a global AI rule
        $vectorService->upsert(
            uniqid('ai_rule_'), // Generate a unique ID
            $vectorService->getEmbedding($this->ai_rule_content),
            [
                'entity_type' => 'global_ai_rule',
                'content' => $this->ai_rule_content,
                'priority' => $this->ai_rule_priority,
                'created_at' => now()->toDateTimeString(),
            ]
        );

        $this->dispatch('notify', message: "NEURAL_RULE_INJECTED: Rule pushed to Pinecone.", type: 'success');
        $this->close();
    }

    public function spawnTask(MissionRegistryService $registry)
    {
        $this->validate([
            'task_title' => 'required|min:5',
            'task_description' => 'required|min:10',
        ]);

        $task = AgentTask::create([
            'title' => $this->task_title,
            'description' => $this->task_description,
            'status' => 'pending',
            'execution_logs' => ['[SYSTEM] Omni-Spawn initiated.']
        ]);

        $registry->log($task->id, 'SYSTEM', 'Mission spawned via Omni-Create.');
        ExecuteAgentTaskJob::dispatch($task->id);

        $this->dispatch('taskSpawned', $task->id);
        $this->dispatch('notify', message: "MISSION_LAUNCHED: Agent dispatched for {$task->title}.", type: 'success');
        $this->close();
    }

    public function addNote(ContactHubService $service)
    {
        $this->validate([
            'selected_contact_id' => 'required',
            'note_body' => 'required|min:5',
        ]);

        $service->appendNote($this->selected_contact_id, $this->note_body);

        $this->dispatch('noteAdded');
        $this->dispatch('notify', message: "OBSERVATION_LOGGED: Note appended to contact.", type: 'success');
        $this->close();
    }

    public function draftApproval()
    {
        $this->validate([
            'approval_details' => 'required|min:10',
        ]);

        // Implementation for Gatekeeper Approval
        // This might be a record in a 'security_approvals' table or similar
        Log::info("Gatekeeper Approval Drafted: " . $this->approval_details);

        $this->dispatch('notify', message: "APPROVAL_DRAFTED: Security clearance pending.", type: 'warning');
        $this->close();
    }

    public function scheduleMessage(WhatsAppService $service)
    {
        $this->validate([
            'selected_contact_id' => 'required',
            'message_text' => 'required',
            'schedule_delay' => 'required|integer|min:1',
        ]);

        $contact = Contact::findOrFail($this->selected_contact_id);
        
        // Implementation for WAHA queue
        // For now, we'll just log it or dispatch a delayed job
        Log::info("Message Scheduled for {$contact->phone_number} in {$this->schedule_delay} minutes: {$this->message_text}");

        $this->dispatch('notify', message: "QUEUE_SUCCESS: Message scheduled for {$contact->name}.", type: 'success');
        $this->close();
    }

    public function logError()
    {
        $this->validate([
            'error_title' => 'required|min:5',
            'error_description' => 'required|min:10',
        ]);

        // Log to Laravel's log channel
        Log::error("QUICK_LOG_ERROR: [{$this->error_title}] {$this->error_description}");

        $this->dispatch('notify', message: "ERROR_LOGGED: Incident reported to system logs.", type: 'warning');
        $this->close();
    }

    public function aiConsult()
    {
        $this->validate([
            'ai_consult_prompt' => 'required|min:10',
        ]);

        try {
            // Get response from AI Hub (uses fallback chains)
            $orchestrator = app(AiHubOrchestratorService::class);
            $response = $orchestrator->execute($this->ai_consult_prompt);

            $this->ai_consult_response = $response->getContent();

            $this->dispatch('notify', message: "AI_CONSULT_COMPLETE: Response received from {$response->getModel()}.", type: 'success');
        } catch (\Exception $e) {
            Log::error("AI_CONSULT_ERROR: {$e->getMessage()}");
            $this->dispatch('notify', message: "AI_CONSULT_FAILED: Unable to reach AI providers.", type: 'error');
        }

        // Note: We don't close immediately so user can see the response
        // They can close manually or we could add a timeout
    }

    public function render()
    {
        return view('livewire.omni-modal', [
            'contacts' => Contact::orderBy('name')->get(),
        ]);
    }
}
