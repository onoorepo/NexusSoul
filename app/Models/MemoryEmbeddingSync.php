<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemoryEmbeddingSync extends Model
{
    protected $fillable = [
        'entity_type',
        'entity_id',
        'pinecone_vector_id',
        'raw_content'
    ];
}
