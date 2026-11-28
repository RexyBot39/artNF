<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuctionSale extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['sale_date' => 'date'];
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(Actor::class, 'house_actor_id');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(Source::class, 'data_source_id');
    }
}
