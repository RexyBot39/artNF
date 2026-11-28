<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Actor extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['in_cohort' => 'boolean'];
    }

    public const KINDS = [
        'individual' => 'Individual collector',
        'foundation' => 'Private foundation',
        'family_collection' => 'Family collection',
        'dealer_collection' => "Dealer's personal collection",
        'gallery' => 'Gallery (business)',
        'museum' => 'Museum',
        'auction_house' => 'Auction house',
        'fair' => 'Art fair',
        'nonprofit' => 'Nonprofit space',
        'corporate_collection' => 'Corporate collection',
        'publisher' => 'Publisher',
    ];

    public function related(): BelongsTo
    {
        return $this->belongsTo(Actor::class, 'related_actor_id');
    }

    public function relatedFrom(): HasMany
    {
        return $this->hasMany(Actor::class, 'related_actor_id');
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_actors')->withPivot('role', 'anonymous_description');
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }
}
