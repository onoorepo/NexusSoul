<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class BaseModel extends Model
{
    public static function tableExists(): bool
    {
        return Schema::hasTable((new static())->getTable());
    }
}