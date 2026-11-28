<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Note extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_private' => 'boolean', 'is_disagreement' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function notable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Private notes are visible only to their author. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('is_private', false));
    }
}
