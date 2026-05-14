<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactRule extends Model
{
    protected $fillable = ['contact_id', 'rule_content', 'priority', 'is_active'];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }
}
