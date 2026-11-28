<?php

namespace Tests\Feature;

use App\Models\AuctionSale;
use App\Services\MarketStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFixtures;
use Tests\TestCase;

class MarketStatsTest extends TestCase
{
    use BuildsFixtures, RefreshDatabase;

    public function test_sell_through_excludes_withdrawn_and_unknown(): void
    {
        $artist = $this->artist();
        $lots = collect([
            $this->lot($artist, 'sold', 1000), $this->lot($artist, 'sold', 2000), $this->lot($artist, 'sold', 3000),
            $this->lot($artist, 'bought_in'), $this->lot($artist, 'withdrawn'), $this->lot($artist, 'unknown'),
        ]);

        $st = app(MarketStats::class)->sellThrough($lots);
        $this->assertSame(0.75, $st['rate']);
        $this->assertSame(4, $st['denominator']);
        $this->assertSame(1, $st['withdrawn']);
        $this->assertSame(1, $st['unknown']);
    }

    public function test_sell_through_is_null_without_known_outcomes(): void
    {
        $artist = $this->artist();
        $st = app(MarketStats::class)->sellThrough([$this->lot($artist, 'withdrawn')]);
        $this->assertNull($st['rate']);
    }

    public function test_fewer_than_five_comparables_returns_rows_without_stats(): void
    {
        $artist = $this->artist();
        foreach ([1000, 2000, 3000, 4000] as $p) {
            $this->lot($artist, 'sold', $p, ['work_id' => $this->work($artist)->id]);
        }
        $r = app(MarketStats::class)->comparables(['artist_id' => $artist->id]);
        $this->assertTrue($r['sparse']);
        $this->assertNull($r['stats']);
        $this->assertCount(4, $r['rows']);
    }

    public function test_stats_use_sale_day_exchange_rate(): void
    {
        $artist = $this->artist();
        foreach ([1000, 2000, 3000, 4000] as $p) {
            $this->lot($artist, 'sold', $p, ['work_id' => $this->work($artist)->id]);
        }
        $this->lot($artist, 'sold', 10000, ['work_id' => $this->work($artist)->id, 'currency' => 'GBP', 'fx_to_usd' => 1.25]);
        $this->lot($artist, 'bought_in', null, ['work_id' => $this->work($artist)->id]);

        $r = app(MarketStats::class)->comparables(['artist_id' => $artist->id]);
        $this->assertFalse($r['sparse']);
        $this->assertSame(12500.0, $r['stats']['high_usd']);
        $this->assertEquals(3000.0, $r['stats']['median_usd']);
        $this->assertSame(5, $r['sold_count']);
        $this->assertCount(6, $r['rows'], 'Unsold lots stay visible');
    }

    public function test_comparables_filter_by_size_medium_and_edition(): void
    {
        $artist = $this->artist();
        $ref = $this->work($artist, ['height_cm' => 100, 'width_cm' => 100]);
        $this->lot($artist, 'sold', 1000, ['work_id' => $this->work($artist, ['height_cm' => 110, 'width_cm' => 100])->id]);
        $this->lot($artist, 'sold', 1000, ['work_id' => $this->work($artist, ['height_cm' => 300, 'width_cm' => 300])->id]);
        $this->lot($artist, 'sold', 1000, ['work_id' => $this->work($artist, ['medium_category' => 'photography'])->id]);
        $this->lot($artist, 'sold', 1000, ['work_id' => $this->work($artist, ['edition_type' => 'impression'])->id]);

        $stats = app(MarketStats::class);
        $r = $stats->comparables($stats->filtersForWork($ref));
        $this->assertCount(1, $r['rows']);
    }

    public function test_impressions_of_an_edition_are_not_repeat_sales(): void
    {
        $artist = $this->artist();
        $edition = $this->work($artist, ['edition_type' => 'edition', 'edition_size' => 10]);
        $imp1 = $this->work($artist, ['edition_type' => 'impression', 'edition_number' => '1', 'edition_parent_id' => $edition->id]);
        $imp2 = $this->work($artist, ['edition_type' => 'impression', 'edition_number' => '2', 'edition_parent_id' => $edition->id]);
        $unique = $this->work($artist);

        $this->lot($artist, 'sold', 100, ['work_id' => $imp1->id, 'sale_date' => '2020-01-01']);
        $this->lot($artist, 'sold', 100, ['work_id' => $imp2->id, 'sale_date' => '2021-01-01']);
        $this->lot($artist, 'sold', 100, ['work_id' => $unique->id, 'sale_date' => '2019-01-01']);
        $this->lot($artist, 'sold', 300, ['work_id' => $unique->id, 'sale_date' => '2024-01-01']);

        $repeats = app(MarketStats::class)->repeatAppearances($artist->id);
        $this->assertCount(1, $repeats);
        $this->assertSame($unique->id, $repeats[0]->first()->work_id);
    }
}
