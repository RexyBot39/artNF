<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movement extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['editor_nominated' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    public const LABEL_KINDS = [
        'algorithmic_theme' => 'Algorithmic theme',
        'critic_proposed' => 'Critic-proposed name',
        'artist_self_description' => 'Artist self-description',
        'historically_established' => 'Historically established movement',
    ];

    public function terms(): HasMany
    {
        return $this->hasMany(MovementTerm::class);
    }

    public function claims(): BelongsToMany
    {
        return $this->belongsToMany(Claim::class)->withPivot('is_counterexample');
    }

    public function artists(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class)->withPivot('artist_rejects_grouping', 'rejection_claim_id');
    }

    public function labelKindLabel(): string
    {
        return self::LABEL_KINDS[$this->label_kind] ?? $this->label_kind;
    }
}
