<?php

namespace App\Livewire\Traits;

use App\Services\ActionProgressService;

trait TracksActionProgress
{
    protected ?string $currentActionId = null;
    protected ActionProgressService $actionProgress;

    public function bootTracksActionProgress(): void
    {
        $this->actionProgress = app(ActionProgressService::class);
    }

    protected function startAction(string $type, string $description, ?float $estimatedDuration = null): string
    {
        $this->currentActionId = $this->actionProgress->startAction($type, $description, $estimatedDuration);
        return $this->currentActionId;
    }

    protected function updateAction(string $actionId, int $percent, ?string $detail = null): void
    {
        $this->actionProgress->updateProgress($actionId, $percent, $detail);
    }

    protected function completeAction(string $actionId): void
    {
        $this->actionProgress->completeAction($actionId);
        if ($this->currentActionId === $actionId) {
            $this->currentActionId = null;
        }
    }

    protected function failAction(string $actionId, string $error = 'Action failed'): void
    {
        $this->actionProgress->failAction($actionId, $error);
        if ($this->currentActionId === $actionId) {
            $this->currentActionId = null;
        }
    }

    protected function cancelAction(string $actionId): bool
    {
        $result = $this->actionProgress->cancelAction($actionId);
        if ($this->currentActionId === $actionId) {
            $this->currentActionId = null;
        }
        return $result;
    }

    protected function getActiveActions(): array
    {
        return $this->actionProgress->getActiveActions();
    }
}