<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Models\ContactTag;
use Illuminate\Support\Facades\DB;

class SyncTags
{
    /**
     * Synchronize tags for a contact.
     */
    public function execute(int $contactId, array $tags): void
    {
        DB::transaction(function () use ($contactId, $tags) {
            // Simple approach: Delete existing and recreate
            ContactTag::where('contact_id', $contactId)->delete();

            foreach ($tags as $tag) {
                // Normalize input: handle ['name' => '..'] or just 'tag_name' string
                $name  = is_array($tag) ? ($tag['name'] ?? $tag['tag_name'] ?? null) : $tag;
                $color = is_array($tag) ? ($tag['color'] ?? $tag['color_code'] ?? '#58a6ff') : '#58a6ff';

                if ($name) {
                    ContactTag::create([
                        'contact_id' => $contactId,
                        'tag_name'   => $name,
                        'color_code' => $color
                    ]);
                }
            }
        });
    }

    /**
     * Add a single tag if it doesn't exist.
     */
    public function addTag(int $contactId, string $name, string $color = '#58a6ff'): void
    {
        ContactTag::firstOrCreate([
            'contact_id' => $contactId,
            'tag_name'   => $name
        ], [
            'color_code' => $color
        ]);
    }
}
