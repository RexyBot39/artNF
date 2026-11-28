<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Source extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'archive_from' => 'date',
            'last_successful_check_at' => 'datetime',
            'may_process_text' => 'boolean',
            'may_archive' => 'boolean',
            'may_display_excerpt' => 'boolean',
            'may_use_images' => 'boolean',
            'may_republish' => 'boolean',
            'has_known_toc' => 'boolean',
        ];
    }

    public const FAMILIES = [
        'criticism' => 'Art criticism and journals',
        'trade' => 'Art trade',
        'architecture' => 'Architecture and design',
        'general_press' => 'Newspapers and business press',
        'regional' => 'Regional and multilingual',
        'institutional' => 'Scholarly and institutional',
        'sales' => 'Sales and collector sources',
    ];

    public function issues(): HasMany
    {
        return $this->hasMany(SourceIssue::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(SourceCheck::class);
    }

    /** Ingesting text for extraction requires an explicit processing right. */
    public function canIngestText(): bool
    {
        return $this->rights_status === 'licensed' && $this->may_process_text;
    }

    public function familyLabel(): string
    {
        return self::FAMILIES[$this->family] ?? $this->family;
    }

    /** Whether the last successful check is older than twice its interval. */
    public function isStale(?\DateTimeInterface $now = null): bool
    {
        if (! $this->check_interval_minutes) {
            return false;
        }
        if (! $this->last_successful_check_at) {
            return true;
        }
        $now = $now ? Carbon::instance($now) : now();

        return $this->last_successful_check_at->lt($now->copy()->subMinutes($this->check_interval_minutes * 2));
    }
}
