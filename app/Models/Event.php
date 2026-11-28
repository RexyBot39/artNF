<?php

namespace App\Models;

use App\Enums\EventType;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Event extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'event_type' => EventType::class,
            'review_status' => ReviewStatus::class,
            'event_date_start' => 'date',
            'event_date_end' => 'date',
            'announced_on' => 'date',
            'first_seen_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'price_amount' => 'decimal:2',
            'price_low' => 'decimal:2',
            'price_high' => 'decimal:2',
        ];
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(EventActor::class);
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(EventEvidence::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(EventRevision::class)->orderByDesc('created_at');
    }

    public function lot(): HasOne
    {
        return $this->hasOne(Lot::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('review_status', ReviewStatus::Accepted->value);
    }

    /** Events sharing a contradiction group, other than this one. */
    public function contradictions()
    {
        if (! $this->contradiction_group) {
            return collect();
        }

        return static::where('contradiction_group', $this->contradiction_group)->whereKeyNot($this->id)->get();
    }

    public function supportingEvidence()
    {
        return $this->evidence->where('relation', 'supports');
    }

    public function dateText(): string
    {
        if (! $this->event_date_start) {
            return 'Date unknown';
        }

        return match ($this->date_precision) {
            'year' => $this->event_date_start->format('Y'),
            'month' => $this->event_date_start->format('M Y'),
            'range' => $this->event_date_start->format('M Y').' – '.($this->event_date_end?->format('M Y') ?? '?'),
            default => $this->event_date_start->format('j M Y'),
        };
    }

    public function priceText(): string
    {
        $fmt = fn ($v) => $this->currency.' '.number_format((float) $v, 0);

        return match ($this->price_basis) {
            'undisclosed' => 'Price undisclosed',
            'reported_range' => 'Reported range '.$fmt($this->price_low).' – '.$fmt($this->price_high),
            'asking' => 'Asking '.($this->price_amount ? $fmt($this->price_amount) : $fmt($this->price_low).' – '.$fmt($this->price_high)),
            'hammer' => $fmt($this->price_amount).' (hammer)',
            'premium' => $fmt($this->price_amount).' (incl. premium)',
            default => $fmt($this->price_amount).' (reported)',
        };
    }
}
