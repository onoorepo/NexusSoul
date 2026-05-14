<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Events\ContactProfileUpdated;

class UpdateContactAttribute
{
    /**
     * Update a specific attribute of a contact and fire an event.
     */
    public function execute(int $contactId, string $key, mixed $value): Contact
    {
        $contact = Contact::findOrFail($contactId);
        
        $oldValue = $contact->{$key};
        $contact->update([$key => $value]);

        event(new ContactProfileUpdated($contact, $key, $oldValue, $value));

        return $contact;
    }
}
