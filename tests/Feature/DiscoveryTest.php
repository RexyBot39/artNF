<?php

namespace Tests\Feature;

use App\Enums\EventType;
use App\Services\DiscoveryService;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFixtures;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use BuildsFixtures, RefreshDatabase;

    public function test_first_critical_attention_ignores_passing_mentions_sponsored_and_reprints(): void
    {
        $src = $this->source();
        $new = $this->artist();
        $old = $this->artist();
        $onlyPassing = $this->artist();
        $onlySponsored = $this->artist();

        $this->doc($src, ['published_on' => now()->subDays(5)], [$new->id => 'substantial']);
        $this->doc($src, ['published_on' => now()->subYears(2)], [$old->id => 'substantial']);
        $this->doc($src, ['published_on' => now()->subDays(5)], [$old->id => 'substantial']);
        $this->doc($src, ['published_on' => now()->subDays(5)], [$onlyPassing->id => 'passing']);
        $this->doc($src, ['published_on' => now()->subDays(5), 'is_sponsored' => true], [$onlySponsored->id => 'substantial']);

        $hits = app(DiscoveryService::class)->firstCriticalAttention(now()->subDays(30), now());
        $this->assertSame([$new->id], $hits->pluck('artist.id')->all());
    }

    public function test_institutional_recognition_uses_accepted_events_only(): void
    {
        $artist = $this->artist();
        $museum = $this->actor(['kind' => 'museum']);
        $ledger = app(LedgerService::class);
        $event = $ledger->record(
            ['event_type' => EventType::InstitutionalSoloShow, 'artist_id' => $artist->id, 'event_date_start' => now()->subDays(10), 'date_precision' => 'day'],
            [['actor_id' => $museum->id, 'role' => 'institution']],
            [['document_id' => $this->doc($this->source())->id, 'evidence_kind' => 'institutional_record']],
        );
        $svc = app(DiscoveryService::class);
        $this->assertCount(0, $svc->institutionalRecognition(now()->subDays(30), now()));
        $ledger->accept($event, $this->editor());
        $this->assertCount(1, $svc->institutionalRecognition(now()->subDays(30), now()));
    }

    public function test_new_market_evidence_includes_first_auction_result(): void
    {
        $artist = $this->artist();
        $this->lot($artist, 'sold', 5000, ['sale_date' => now()->subDays(3)]);
        $hits = app(DiscoveryService::class)->newMarketEvidence(now()->subDays(30), now());
        $this->assertSame($artist->id, $hits->first()['artist']->id);
    }

    public function test_late_career_rediscovery_after_long_gap(): void
    {
        $src = $this->source();
        $artist = $this->artist(['birth_year' => 1941]);
        $this->doc($src, ['published_on' => now()->subYears(15)], [$artist->id => 'substantial']);
        $this->doc($src, ['published_on' => now()->subDays(4)], [$artist->id => 'substantial']);

        $hits = app(DiscoveryService::class)->lateCareerRediscovery(now()->subDays(30), now());
        $this->assertSame($artist->id, $hits->first()['artist']->id);
        $this->assertGreaterThanOrEqual(10, $hits->first()['gap_years']);
    }

    public function test_why_surfaced_flags_single_gallery_campaign(): void
    {
        $gallery = $this->actor(['kind' => 'gallery', 'name' => 'Campaign Gallery']);
        $artist = $this->artist();
        foreach ([1, 2, 3] as $i) {
            $this->doc($this->source(), ['published_on' => now()->subDays($i), 'writer_id' => $this->writer()->id, 'campaign_actor_id' => $gallery->id], [$artist->id => 'substantial']);
        }
        $this->doc($this->source(), ['published_on' => now()->subDays(4), 'writer_id' => $this->writer()->id], [$artist->id => 'substantial']);

        $why = app(DiscoveryService::class)->whySurfaced($artist, now()->subDays(30));
        $this->assertCount(4, $why['documents']);
        $this->assertSame(4, $why['distinct_writers']);
        $this->assertTrue($why['campaign_dominant']);
        $this->assertSame('Campaign Gallery', $why['campaign_actor']->name);
    }

    public function test_why_surfaced_collapses_syndicated_copies(): void
    {
        $artist = $this->artist();
        $origin = $this->doc($this->source(), ['article_type' => 'press_release'], [$artist->id => 'substantial']);
        foreach (range(1, 5) as $i) {
            $this->doc($this->source(), ['origin_document_id' => $origin->id, 'article_type' => 'press_release'], [$artist->id => 'substantial']);
        }
        $why = app(DiscoveryService::class)->whySurfaced($artist);
        $this->assertCount(1, $why['documents']);
        $this->assertSame(5, $why['syndicated_copies_collapsed']);
    }
}
