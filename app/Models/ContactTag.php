<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactTag extends Model
{
    protected $fillable = ['contact_id', 'tag_name', 'color_code'];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }
}
