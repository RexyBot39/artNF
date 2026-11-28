<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentMention extends Model
{
    protected $guarded = [];

    public const PROMINENCE_WEIGHT = ['cover' => 4, 'interview_subject' => 3, 'substantial' => 2, 'passing' => 1];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }
}
