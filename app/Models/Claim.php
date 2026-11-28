<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Claim extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['places' => 'array', 'historical_comparisons' => 'array'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function writer(): BelongsTo
    {
        return $this->belongsTo(Writer::class);
    }

    public function artists(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class);
    }

    public function movements(): BelongsToMany
    {
        return $this->belongsToMany(Movement::class)->withPivot('is_counterexample');
    }
}
