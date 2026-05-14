<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Redirect;

/**
 * Legacy Bridge Component
 * 
 * This component has been migrated to the new AI Model Hub.
 * It now redirects to the System Settings page for AI configuration.
 * 
 * @deprecated Use SystemSettings for AI Model Hub management
 */
class GeminiManager extends Component
{
    public function mount()
    {
        // Redirect to the new AI Hub management interface
        return redirect()->route('settings');
    }

    public function render()
    {
        // This should not be reached, but just in case
        return view('livewire.gemini-manager-redirect')->layout('layouts.app');
    }
}