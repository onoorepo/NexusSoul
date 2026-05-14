<?php

namespace App\Listeners;

use App\Events\ContactProfileUpdated;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ClearContactCache
{
    /**
     * Handle the event.
     */
    public function handle(ContactProfileUpdated $event): void
    {
        $contactId = $event->contact->id;
        Cache::forget("contact_profile_{$contactId}");
        
        Log::info("Cache cleared for contact #{$contactId} due to update on: {$event->attribute}");
    }
}
