<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Artist extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['mediums' => 'array', 'is_collective' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Artist $artist) {
            $artist->local_id ??= (string) Str::ulid();
            $artist->sort_name ??= $artist->display_name;
        });
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(ArtistAlias::class);
    }

    public function works(): HasMany
    {
        return $this->hasMany(Work::class);
    }

    public function mentions(): HasMany
    {
        return $this->hasMany(DocumentMention::class);
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'document_mentions')->withPivot('prominence', 'work_id', 'match_status');
    }

    public function claims(): BelongsToMany
    {
        return $this->belongsToMany(Claim::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }

    public function movements(): BelongsToMany
    {
        return $this->belongsToMany(Movement::class)->withPivot('artist_rejects_grouping', 'rejection_claim_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class, 'collective_memberships', 'collective_id', 'member_id')->withPivot('from_year', 'to_year');
    }

    public function collectives(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class, 'collective_memberships', 'member_id', 'collective_id')->withPivot('from_year', 'to_year');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable');
    }

    public function lifeDates(): string
    {
        if (! $this->birth_year) {
            return '';
        }

        return $this->death_year ? "{$this->birth_year}–{$this->death_year}" : "b. {$this->birth_year}";
    }
}
