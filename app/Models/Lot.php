<?php

namespace App\Models;

use App\Enums\LotStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lot extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => LotStatus::class,
            'estimate_low' => 'decimal:2',
            'estimate_high' => 'decimal:2',
            'hammer_price' => 'decimal:2',
            'price_with_premium' => 'decimal:2',
            'fx_to_usd' => 'decimal:6',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(AuctionSale::class, 'auction_sale_id');
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /** Converts at the stored sale-day rate; never at today's rate. */
    public function toUsd(?string $amount): ?float
    {
        if ($amount === null) {
            return null;
        }
        if ($this->currency === 'USD') {
            return (float) $amount;
        }

        return $this->fx_to_usd ? round((float) $amount * (float) $this->fx_to_usd, 2) : null;
    }

    public function money(?string $amount): string
    {
        return $amount === null ? '—' : $this->currency.' '.number_format((float) $amount, 0);
    }
}
