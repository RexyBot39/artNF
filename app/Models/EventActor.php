<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventActor extends Model
{
    protected $guarded = [];

    public const BUYER_ROLES = ['buyer', 'recipient'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    public function displayName(): string
    {
        return $this->actor?->name ?? ($this->anonymous_description ? "“{$this->anonymous_description}”" : 'Unidentified');
    }
}
