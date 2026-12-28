<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupercomputoAlert extends Model
{
    protected $fillable = [
        'supercomputo_id',
        'level',
        'title',
        'message',
    ];

    public function supercomputo(): BelongsTo
    {
        return $this->belongsTo(Supercomputo::class);
    }
}
