<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactNote extends Model
{
    protected $fillable = ['contact_id', 'note_body'];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }
}
