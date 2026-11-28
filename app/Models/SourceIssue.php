<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourceIssue extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date'];
    }

    public const COVERAGE_LABELS = [
        'complete' => 'Fully indexed',
        'quiet' => 'Quiet period — no relevant items',
        'missed' => 'Missed — not yet indexed',
        'limited_access' => 'Limited access — metadata only',
        'pending' => 'Awaiting import',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function coverageLabel(): string
    {
        return self::COVERAGE_LABELS[$this->coverage_status] ?? $this->coverage_status;
    }
}
