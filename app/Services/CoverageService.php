<?php

namespace App\Services;

use App\Models\DocumentMention;
use App\Models\Source;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Plan §2, editorial coverage. Counts by prominence per outlet, normalized by
 * that outlet's own output in the window, always alongside the raw count.
 */
class CoverageService
{
    /**
     * @param  int[]  $artistIds
     * @return Collection<int, array{artist_id: int, total: int, weighted: int, by_prominence: array, by_outlet: Collection}>
     */
    public function compareArtists(array $artistIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $output = $this->outletOutput($from, $to);

        $rows = DB::table('document_mentions')
            ->join('documents', 'documents.id', '=', 'document_mentions.document_id')
            ->whereIn('document_mentions.artist_id', $artistIds)
            ->whereIn('document_mentions.match_status', DiscoveryService::COUNTED_MATCHES)
            ->whereNull('documents.origin_document_id')
            ->where('documents.retracted', false)
            ->whereBetween('documents.published_on', [$from->toDateString(), $to->toDateString()])
            ->select('document_mentions.artist_id', 'document_mentions.prominence', 'documents.source_id', 'documents.article_type', 'documents.is_sponsored')
            ->get();

        $weights = DocumentMention::PROMINENCE_WEIGHT;

        return collect($artistIds)->map(function ($id) use ($rows, $output, $weights) {
            $mine = $rows->where('artist_id', $id);

            return [
                'artist_id' => $id,
                'total' => $mine->count(),
                'sponsored' => $mine->where('is_sponsored', true)->count(),
                'weighted' => $mine->sum(fn ($r) => $weights[$r->prominence] ?? 1),
                'by_prominence' => $mine->countBy('prominence')->all(),
                'by_outlet' => $mine->groupBy('source_id')->map(fn ($g, $sourceId) => [
                    'source_id' => $sourceId,
                    'count' => $g->count(),
                    'outlet_output' => $output[$sourceId] ?? 0,
                    'per_100_items' => ($output[$sourceId] ?? 0) ? round(100 * $g->count() / $output[$sourceId], 1) : null,
                ])->values(),
            ];
        });
    }

    /** Writers' output in the window and which artists they covered. */
    public function compareWriters(array $writerIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DB::table('documents')
            ->whereIn('writer_id', $writerIds)
            ->whereNull('origin_document_id')
            ->whereBetween('published_on', [$from->toDateString(), $to->toDateString()])
            ->select('writer_id', 'source_id', 'article_type')
            ->get()->groupBy('writer_id')
            ->map(fn ($g, $w) => [
                'writer_id' => $w,
                'total' => $g->count(),
                'by_type' => $g->countBy('article_type')->all(),
                'outlets' => $g->pluck('source_id')->unique()->count(),
            ]);
    }

    /** @return array<int, int> source_id => original items published in window */
    public function outletOutput(CarbonInterface $from, CarbonInterface $to): array
    {
        return DB::table('documents')
            ->whereNull('origin_document_id')
            ->where('retracted', false)
            ->whereBetween('published_on', [$from->toDateString(), $to->toDateString()])
            ->groupBy('source_id')->selectRaw('source_id, count(*) as n')
            ->pluck('n', 'source_id')->map(fn ($n) => (int) $n)->all();
    }

    /** Monthly coverage report by region and language (plan §3). */
    public function coverageByRegionAndLanguage(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $output = $this->outletOutput($from, $to);

        return Source::all()->groupBy(fn (Source $s) => ($s->territory ?: 'Unspecified').' · '.strtoupper($s->language))
            ->map(fn ($g, $k) => [
                'group' => $k,
                'sources' => $g->count(),
                'licensed' => $g->where('rights_status', 'licensed')->count(),
                'items' => $g->sum(fn ($s) => $output[$s->id] ?? 0),
            ])->sortByDesc('items')->values();
    }
}
