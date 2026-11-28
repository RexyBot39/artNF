<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'first_seen_at' => 'datetime',
            'is_cover' => 'boolean',
            'is_sponsored' => 'boolean',
            'is_contributor_opinion' => 'boolean',
            'retracted' => 'boolean',
        ];
    }

    public const TYPES = [
        'review' => 'Review', 'interview' => 'Interview', 'feature' => 'Feature', 'profile' => 'Profile',
        'news' => 'News', 'criticism' => 'Criticism', 'essay' => 'Essay', 'market_report' => 'Market report',
        'fair_report' => 'Fair report', 'press_release' => 'Press release', 'listing' => 'Listing',
        'sponsored' => 'Sponsored', 'opinion' => 'Opinion', 'catalogue' => 'Catalogue',
        'accession_record' => 'Accession record',
    ];

    /** Article types that count as sustained critical attention (plan §4). */
    public const CRITICAL_TYPES = ['review', 'criticism', 'essay', 'interview', 'profile', 'feature'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(SourceIssue::class, 'source_issue_id');
    }

    public function writer(): BelongsTo
    {
        return $this->belongsTo(Writer::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'origin_document_id');
    }

    public function reprints(): HasMany
    {
        return $this->hasMany(Document::class, 'origin_document_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Actor::class, 'campaign_actor_id');
    }

    public function mentions(): HasMany
    {
        return $this->hasMany(DocumentMention::class);
    }

    public function artists(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class, 'document_mentions')->withPivot('prominence', 'work_id', 'match_status');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /** Excludes syndicated copies, so each account counts once. */
    public function scopeOriginal(Builder $q): Builder
    {
        return $q->whereNull('origin_document_id');
    }

    public function scopeLive(Builder $q): Builder
    {
        return $q->where('retracted', false);
    }

    /** The account this item ultimately repeats (itself if original). */
    public function originatingId(): int
    {
        return $this->origin_document_id ?? $this->id;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->article_type] ?? $this->article_type;
    }

    /** Labels shown next to the title so sponsored or opinion pieces are never mistaken for reporting. */
    public function flags(): array
    {
        return array_values(array_filter([
            $this->is_cover ? 'Cover' : null,
            $this->is_sponsored ? 'Sponsored' : null,
            $this->is_contributor_opinion ? 'Contributor opinion' : null,
            $this->origin_document_id ? 'Syndicated copy' : null,
            $this->access_level !== 'full_text' ? ucfirst(str_replace('_', ' ', $this->access_level)).' only' : null,
            $this->retracted ? 'Retracted' : null,
        ]));
    }
}
