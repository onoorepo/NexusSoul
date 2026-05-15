<?php

namespace App\Livewire;

use Livewire\Component;
use App\Livewire\Traits\HasFooterServerMetrics;
use App\Livewire\Traits\HasFooterAiHubMetrics;
use App\Livewire\Traits\HasFooterLogMetrics;
use App\Livewire\Traits\HasFooterQuickActions;

class Footer extends Component
{
    use HasFooterServerMetrics, HasFooterAiHubMetrics, HasFooterLogMetrics, HasFooterQuickActions;

    /**
     * Livewire event listeners for real-time updates
     */
    public function getListeners(): array
    {
        return array_merge(
            $this->serverMetricsListeners(),
            $this->aiHubMetricsListeners(),
            $this->logMetricsListeners(),
            $this->quickActionsListeners(),
            [
                // Drawer & Terminal actions
                'execute-artisan-command' => 'executeArtisanCommand',
                'save-scratchpad' => 'saveScratchpad',
                'clear-scratchpad' => 'clearScratchpad',
                // Direct UI actions from Alpine store
                'togglePomodoro' => 'togglePomodoro',
                'toggleGlobalAudio' => 'toggleGlobalAudio',
                'copy-to-clipboard' => 'copyToClipboard',
                'refreshGitStatus' => 'refreshGitStatus',
                'toggleShortcut' => 'toggleShortcut',
            ]
        );
    }

    public function mount(): void
    {
        $this->mountFooterServerMetrics();
        $this->mountFooterAiHubMetrics();
        $this->mountFooterLogMetrics();
        $this->mountFooterQuickActions();
    }

    public function render()
    {
        return view('livewire.components.footer');
    }
}
