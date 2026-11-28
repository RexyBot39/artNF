<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Work extends Model
{
    protected $guarded = [];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function editionParent(): BelongsTo
    {
        return $this->belongsTo(Work::class, 'edition_parent_id');
    }

    public function impressions(): HasMany
    {
        return $this->hasMany(Work::class, 'edition_parent_id');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function dimensionsText(): string
    {
        $parts = array_filter([$this->height_cm, $this->width_cm, $this->depth_cm], fn ($v) => $v !== null);

        return $parts ? implode(' × ', array_map(fn ($v) => rtrim(rtrim((string) $v, '0'), '.'), $parts)).' cm' : 'Dimensions unrecorded';
    }

    /** Surface area in cm², used to bracket comparable sizes. */
    public function area(): ?float
    {
        return ($this->height_cm && $this->width_cm) ? (float) $this->height_cm * (float) $this->width_cm : null;
    }

    public function editionText(): string
    {
        return match ($this->edition_type) {
            'edition' => 'Edition'.($this->edition_size ? " of {$this->edition_size}" : ''),
            'impression' => 'Impression '.($this->edition_number ?? '?').($this->edition_size ? "/{$this->edition_size}" : ''),
            default => 'Unique',
        };
    }
}
