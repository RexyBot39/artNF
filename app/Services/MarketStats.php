<?php

namespace App\Services;

use App\Enums\LotStatus;
use App\Models\Lot;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Plan §7. Prices are always shown in their original currency; USD figures use
 * the stored sale-day rate. Fewer than five comparables means rows, not stats.
 */
class MarketStats
{
    public const MIN_COMPARABLES_FOR_STATS = 5;

    /**
     * Sell-through = sold / (sold + bought in), over lots with known outcomes.
     * Withdrawn, unknown and upcoming lots are reported but never in the rate.
     *
     * @param  iterable<Lot>  $lots
     * @return array{rate: ?float, sold: int, bought_in: int, withdrawn: int, unknown: int, upcoming: int, denominator: int}
     */
    public function sellThrough(iterable $lots): array
    {
        $counts = ['sold' => 0, 'bought_in' => 0, 'withdrawn' => 0, 'unknown' => 0, 'upcoming' => 0];
        foreach ($lots as $lot) {
            $counts[$lot->status->value]++;
        }
        $denominator = $counts['sold'] + $counts['bought_in'];

        return $counts + [
            'denominator' => $denominator,
            'rate' => $denominator > 0 ? round($counts['sold'] / $denominator, 4) : null,
        ];
    }

    /**
     * @param  array{artist_id?: int, medium_category?: string, edition_type?: string,
     *     area_min?: float, area_max?: float, from?: string, to?: string,
     *     price_basis?: 'hammer'|'premium', include_unsold?: bool}  $filters
     * @return array{rows: Collection<int, Lot>, sold_count: int, sparse: bool, stats: ?array, sell_through: array, price_basis: string}
     */
    public function comparables(array $filters): array
    {
        $basis = $filters['price_basis'] ?? 'premium';
        $q = Lot::query()->with(['sale.house', 'work', 'artist'])
            ->join('auction_sales', 'auction_sales.id', '=', 'lots.auction_sale_id')
            ->select('lots.*')
            ->where('lots.status', '!=', LotStatus::Upcoming->value);

        $this->applyFilters($q, $filters);

        $rows = $q->orderByDesc('auction_sales.sale_date')->get();
        $sold = $rows->filter(fn (Lot $l) => $l->status === LotStatus::Sold);
        $column = $basis === 'hammer' ? 'hammer_price' : 'price_with_premium';
        $usd = $sold->map(fn (Lot $l) => $l->toUsd($l->{$column}))->filter(fn ($v) => $v !== null)->sort()->values();

        $sparse = $usd->count() < self::MIN_COMPARABLES_FOR_STATS;
        $stats = $sparse ? null : [
            'n' => $usd->count(),
            'low_usd' => $usd->first(),
            'median_usd' => $this->median($usd),
            'high_usd' => $usd->last(),
        ];

        if (! ($filters['include_unsold'] ?? true)) {
            $rows = $sold->values();
        }

        return [
            'rows' => $rows,
            'sold_count' => $sold->count(),
            'sparse' => $sparse,
            'stats' => $stats,
            'sell_through' => $this->sellThrough($q->clone()->get()),
            'price_basis' => $basis,
        ];
    }

    /** Builds comparable filters from a reference work: same artist, medium and edition type, area within ±50%. */
    public function filtersForWork(Work $work, float $areaTolerance = 0.5): array
    {
        $filters = [
            'artist_id' => $work->artist_id,
            'medium_category' => $work->medium_category,
            'edition_type' => $work->edition_type ?? 'unique',
        ];
        if ($area = $work->area()) {
            $filters['area_min'] = $area * (1 - $areaTolerance);
            $filters['area_max'] = $area * (1 + $areaTolerance);
        }

        return array_filter($filters, fn ($v) => $v !== null);
    }

    /**
     * Repeat appearances of the same identified work. Impressions are separate
     * works, so two impressions of an edition never form a repeat sale.
     *
     * @return Collection<int, Collection<int, Lot>>
     */
    public function repeatAppearances(int $artistId): Collection
    {
        return Lot::with('sale.house', 'work')
            ->where('artist_id', $artistId)
            ->whereNotNull('work_id')
            ->get()
            ->sortBy(fn (Lot $l) => $l->sale->sale_date)
            ->groupBy('work_id')
            ->filter(fn ($g) => $g->count() > 1)
            ->values();
    }

    private function applyFilters(Builder $q, array $f): void
    {
        if (isset($f['artist_id'])) {
            $q->where('lots.artist_id', $f['artist_id']);
        }
        if (isset($f['from'])) {
            $q->where('auction_sales.sale_date', '>=', $f['from']);
        }
        if (isset($f['to'])) {
            $q->where('auction_sales.sale_date', '<=', $f['to']);
        }
        if (isset($f['medium_category']) || isset($f['edition_type']) || isset($f['area_min']) || isset($f['area_max'])) {
            $q->whereHas('work', function (Builder $w) use ($f) {
                if (isset($f['medium_category'])) {
                    $w->where('medium_category', $f['medium_category']);
                }
                if (isset($f['edition_type'])) {
                    $w->where('edition_type', $f['edition_type']);
                }
                if (isset($f['area_min'])) {
                    $w->whereRaw('height_cm * width_cm >= ?', [$f['area_min']]);
                }
                if (isset($f['area_max'])) {
                    $w->whereRaw('height_cm * width_cm <= ?', [$f['area_max']]);
                }
            });
        }
    }

    private function median(Collection $sorted): ?float
    {
        $n = $sorted->count();
        if ($n === 0) {
            return null;
        }
        $mid = intdiv($n, 2);

        return $n % 2 ? $sorted[$mid] : round(($sorted[$mid - 1] + $sorted[$mid]) / 2, 2);
    }
}
