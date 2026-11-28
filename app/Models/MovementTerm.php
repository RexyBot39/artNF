<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovementTerm extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function movement(): BelongsTo
    {
        return $this->belongsTo(Movement::class);
    }
}
