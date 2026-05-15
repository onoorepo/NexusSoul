<?php

namespace App\Livewire;

use App\Livewire\Traits\HasSearch;
use App\Livewire\Traits\HasAiMonitoring;
use App\Livewire\Traits\HasOmniActions;
use App\Livewire\Traits\HasCrisisControl;
use App\Livewire\Traits\HasHeaderTelemetry;
use Livewire\Component;

class Header extends Component
{
    use HasSearch, HasAiMonitoring, HasOmniActions, HasCrisisControl, HasHeaderTelemetry;

    /**
     * Livewire event listeners for real-time updates (merged from all traits)
     */
    public function getListeners(): array
    {
        return array_merge(
            $this->aiMonitoringListeners(),
            $this->headerTelemetryListeners(),
            [
                'openSearch' => 'openSearch',
                'closeSearch' => 'closeSearch',
            ]
        );
    }

    public function mount(): void
    {
        $this->mountSearchState();
        $this->mountAiMonitoring();
        $this->mountCrisisControl();
        $this->mountHeaderTelemetry();
    }

    public function openSearch(): void
    {
        $this->searchOpen = true;
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->selectedResultIndex = 0;
        
        // Notify global Alpine state
        $this->dispatch('searchOpened');
    }

    public function closeSearch(): void
    {
        $this->searchOpen = false;
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->selectedResultIndex = 0;
        
        // Notify global Alpine state
        $this->dispatch('searchClosed');
    }

    public function render()
    {
        return view('livewire.components.header');
    }
}