<?php

namespace App\Services;

use App\Enums\EventType;
use App\Enums\LotStatus;
use App\Models\Artist;
use App\Models\Document;
use App\Models\Event;
use App\Models\Lot;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Plan §4. Three entry points plus late-career rediscovery, all measured
 * against the monitored archive (never claimed as historical firsts). The
 * dimensions stay separate: no overall reputation score.
 */
class DiscoveryService
{
    public const SIGNIFICANT_PROMINENCE = ['cover', 'substantial', 'interview_subject'];

    public const REDISCOVERY_GAP_YEARS = 10;

    /** Unreviewed fuzzy or homonym matches never count toward discovery. */
    public const COUNTED_MATCHES = ['auto', 'confirmed'];

    /** Artists whose first sustained critical item in the archive falls in the window. */
    public function firstCriticalAttention(CarbonInterface $from, CarbonInterface $to, array $filters = []): Collection
    {
        $firsts = DB::table('document_mentions')
            ->join('documents', 'documents.id', '=', 'document_mentions.document_id')
            ->whereNull('documents.origin_document_id')
            ->where('documents.retracted', false)
            ->where('documents.is_sponsored', false)
            ->whereIn('documents.article_type', Document::CRITICAL_TYPES)
            ->whereIn('document_mentions.prominence', self::SIGNIFICANT_PROMINENCE)
            ->whereIn('document_mentions.match_status', self::COUNTED_MATCHES)
            ->groupBy('document_mentions.artist_id')
            ->selectRaw('document_mentions.artist_id, min(documents.published_on) as first_on')
            ->get()->keyBy('artist_id');

        return $this->inWindow($firsts, $from, $to, $filters, 'first_critical_attention');
    }

    public function institutionalRecognition(CarbonInterface $from, CarbonInterface $to, array $filters = []): Collection
    {
        $types = collect(EventType::cases())->filter->isInstitutionalRecognition()->map->value->all();

        return $this->firstEventOfTypes($types, $from, $to, $filters, 'institutional_recognition');
    }

    /** First disclosed primary sale, first auction result or first named buyer on record. */
    public function newMarketEvidence(CarbonInterface $from, CarbonInterface $to, array $filters = []): Collection
    {
        $types = collect(EventType::cases())->filter->isMarketEvidence()->map->value->all();
        $events = Event::published()->whereIn('event_type', $types)->whereNotNull('event_date_start')
            ->groupBy('artist_id')->selectRaw('artist_id, min(event_date_start) as first_on')->get()->keyBy('artist_id');

        $lots = Lot::join('auction_sales', 'auction_sales.id', '=', 'lots.auction_sale_id')
            ->where('lots.status', LotStatus::Sold->value)
            ->groupBy('lots.artist_id')->selectRaw('lots.artist_id, min(auction_sales.sale_date) as first_on')->get()->keyBy('artist_id');

        $merged = collect();
        foreach ($events->keys()->merge($lots->keys())->unique() as $id) {
            $dates = array_filter([$events[$id]->first_on ?? null, $lots[$id]->first_on ?? null]);
            $merged[$id] = (object) ['artist_id' => $id, 'first_on' => min($dates)];
        }

        return $this->inWindow($merged, $from, $to, $filters, 'new_market_evidence');
    }

    /**
     * Late-career rediscovery: renewed critical attention in the window after a
     * long gap, or first archive attention for an artist past mid-career.
     */
    public function lateCareerRediscovery(CarbonInterface $from, CarbonInterface $to, array $filters = []): Collection
    {
        $rows = DB::table('document_mentions')
            ->join('documents', 'documents.id', '=', 'document_mentions.document_id')
            ->whereNull('documents.origin_document_id')
            ->where('documents.retracted', false)
            ->whereIn('documents.article_type', Document::CRITICAL_TYPES)
            ->whereIn('document_mentions.prominence', self::SIGNIFICANT_PROMINENCE)
            ->whereIn('document_mentions.match_status', self::COUNTED_MATCHES)
            ->select('document_mentions.artist_id', 'documents.published_on')
            ->orderBy('documents.published_on')
            ->get()->groupBy('artist_id');

        $hits = collect();
        foreach ($rows as $artistId => $mentions) {
            $dates = $mentions->pluck('published_on')->map(fn ($d) => Carbon::parse($d));
            $inWindow = $dates->filter(fn ($d) => $d->between($from, $to));
            if ($inWindow->isEmpty()) {
                continue;
            }
            $before = $dates->filter(fn ($d) => $d->lt($from));
            $gapYears = $before->isEmpty() ? null : $before->max()->diffInYears($inWindow->min());
            $hits[$artistId] = ['gap_years' => $gapYears, 'first_on' => $inWindow->min()];
        }

        $artists = $this->filtered(Artist::whereIn('id', $hits->keys()), $filters)->get();
        $year = (int) $to->format('Y');

        return $artists->filter(function (Artist $a) use ($hits, $year) {
            $h = $hits[$a->id];
            $older = $a->career_stage === 'late_career' || ($a->birth_year && $year - $a->birth_year >= 60);

            return ($h['gap_years'] !== null && $h['gap_years'] >= self::REDISCOVERY_GAP_YEARS)
                || ($h['gap_years'] === null && $older);
        })->map(fn (Artist $a) => [
            'artist' => $a,
            'path' => 'late_career_rediscovery',
            'first_on' => $hits[$a->id]['first_on'],
            'gap_years' => $hits[$a->id]['gap_years'],
        ])->values();
    }

    /**
     * The "why surfaced" panel: every source, who engaged and how, whether it
     * persisted, and how much traces to one gallery campaign.
     */
    public function whySurfaced(Artist $artist, ?CarbonInterface $since = null): array
    {
        $docs = $artist->documents()->with(['source', 'writer', 'campaign', 'reprints'])
            ->where('retracted', false)
            ->orderBy('published_on')->get();

        $originals = $docs->whereNull('origin_document_id');
        $recent = $since ? $originals->filter(fn ($d) => $d->published_on && $d->published_on->gte($since)) : $originals;

        $claims = $artist->claims()->with('writer', 'document.source')->whereIn('status', ['accepted', 'in_review'])->get();

        $campaigns = $recent->toBase()->groupBy(fn ($d) => $d->campaign_actor_id ?? ($d->article_type === 'press_release' ? 'press_release' : 'none'));
        $largestCampaign = $campaigns->except('none')->sortByDesc(fn ($g) => $g->count())->first();
        $campaignShare = $recent->count() ? round(($largestCampaign?->count() ?? 0) / $recent->count(), 3) : 0;

        $first = $originals->pluck('published_on')->filter()->min();
        $recentDates = $recent->pluck('published_on')->filter();
        $priorYears = $first && $since ? $first->diffInYears($since) : 0;

        return [
            'artist' => $artist,
            'documents' => $recent->values(),
            'syndicated_copies_collapsed' => $docs->whereNotNull('origin_document_id')->count(),
            'distinct_writers' => $recent->pluck('writer_id')->filter()->unique()->count(),
            'distinct_outlets' => $recent->pluck('source_id')->unique()->count(),
            'claims' => $claims,
            'stances' => $claims->countBy('stance'),
            'persisted_days' => $recentDates->isNotEmpty() ? (int) $recentDates->min()->diffInDays($recentDates->max()) : 0,
            'campaign_share' => $campaignShare,
            'campaign_actor' => $largestCampaign?->first()?->campaign,
            'campaign_dominant' => $recent->count() >= 2 && $campaignShare >= 0.5,
            'archive_first_on' => $first,
            'long_local_record' => $priorYears >= 3 && $originals->count() >= 4,
            'description' => $this->describe($recent->count(), $priorYears, $originals->count()),
        ];
    }

    /** All entry points together, keyed by path. */
    public function all(CarbonInterface $from, CarbonInterface $to, array $filters = []): array
    {
        return [
            'first_critical_attention' => $this->firstCriticalAttention($from, $to, $filters),
            'institutional_recognition' => $this->institutionalRecognition($from, $to, $filters),
            'new_market_evidence' => $this->newMarketEvidence($from, $to, $filters),
            'late_career_rediscovery' => $this->lateCareerRediscovery($from, $to, $filters),
        ];
    }

    private function describe(int $recent, float $priorYears, int $total): string
    {
        if ($total === $recent && $total <= 1) {
            return 'First item in the monitored archive.';
        }
        if ($priorYears >= 3) {
            return 'Has '.floor($priorYears).' years of earlier coverage in the archive; recent attention extends an existing record.';
        }

        return "{$recent} recent item(s); limited earlier coverage in the archive.";
    }

    private function firstEventOfTypes(array $types, CarbonInterface $from, CarbonInterface $to, array $filters, string $path): Collection
    {
        $firsts = Event::published()->whereIn('event_type', $types)->whereNotNull('event_date_start')
            ->groupBy('artist_id')->selectRaw('artist_id, min(event_date_start) as first_on')->get()->keyBy('artist_id');

        return $this->inWindow($firsts, $from, $to, $filters, $path);
    }

    private function inWindow(Collection $firsts, CarbonInterface $from, CarbonInterface $to, array $filters, string $path): Collection
    {
        $ids = $firsts->filter(fn ($r) => Carbon::parse($r->first_on)->between($from, $to))->keys();
        $artists = $this->filtered(Artist::whereIn('id', $ids), $filters)->get();

        return $artists->map(fn (Artist $a) => [
            'artist' => $a,
            'path' => $path,
            'first_on' => Carbon::parse($firsts[$a->id]->first_on),
        ])->sortByDesc('first_on')->values();
    }

    private function filtered($q, array $filters)
    {
        if (! empty($filters['region'])) {
            $q->where('region', $filters['region']);
        }
        if (! empty($filters['career_stage'])) {
            $q->where('career_stage', $filters['career_stage']);
        }
        if (! empty($filters['medium'])) {
            $q->whereJsonContains('mediums', $filters['medium']);
        }

        return $q;
    }
}
