<?php

namespace Tests\Feature;

use App\Enums\EventType;
use App\Enums\ReviewStatus;
use App\Models\Event;
use App\Models\User;
use App\Services\CollectorProfile;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Support\BuildsFixtures;
use Tests\TestCase;

/**
 * Adversarial set from plan §6/§10: purchases, loans, gifts, consignments,
 * staging, anonymous buyers and conflicting dates must each land correctly.
 */
class LedgerAttributionTest extends TestCase
{
    use BuildsFixtures, RefreshDatabase;

    private LedgerService $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledger = app(LedgerService::class);
    }

    public function test_named_purchase_requires_named_buyer(): void
    {
        $artist = $this->artist();
        $doc = $this->doc($this->source());

        $this->expectException(InvalidArgumentException::class);
        $this->ledger->record(
            ['event_type' => EventType::SelfReportedPurchase, 'artist_id' => $artist->id],
            [['role' => 'buyer', 'anonymous_description' => 'a private collector']],
            [['document_id' => $doc->id, 'evidence_kind' => 'self_report']],
        );
    }

    public function test_self_reported_purchase_requires_self_report_evidence(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->ledger->record(
            ['event_type' => EventType::SelfReportedPurchase, 'artist_id' => $this->artist()->id],
            [['actor_id' => $this->actor()->id, 'role' => 'buyer']],
            [['document_id' => $this->doc($this->source())->id, 'evidence_kind' => 'press']],
        );
    }

    public function test_anonymous_sale_cannot_name_a_buyer(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->ledger->record(
            ['event_type' => EventType::AnonymousReportedSale, 'artist_id' => $this->artist()->id],
            [['actor_id' => $this->actor()->id, 'role' => 'buyer']],
            [['document_id' => $this->doc($this->source())->id, 'evidence_kind' => 'press']],
        );
    }

    public function test_anonymous_fair_sale_is_excluded_from_named_buyer_totals(): void
    {
        $editor = $this->editor();
        $artist = $this->artist();
        $collector = $this->actor();
        $doc = $this->doc($this->source(), ['article_type' => 'fair_report']);

        $event = $this->ledger->record(
            ['event_type' => EventType::AnonymousReportedSale, 'artist_id' => $artist->id, 'event_date_start' => now()->subWeek()],
            [['role' => 'anonymous_buyer', 'anonymous_description' => 'a European collection']],
            [['document_id' => $doc->id, 'evidence_kind' => 'press']],
        );
        $this->ledger->accept($event, $editor);

        $profile = app(CollectorProfile::class)->build($collector);
        $this->assertSame(0, $profile['purchase_count']);
        $this->assertSame('“a European collection”', $event->participants->first()->displayName());
    }

    public function test_consignment_does_not_assign_ownership_without_owner_source(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->ledger->record(
            ['event_type' => EventType::Consignment, 'artist_id' => $this->artist()->id],
            [['actor_id' => $this->actor(['kind' => 'gallery'])->id, 'role' => 'consignor'],
                ['actor_id' => $this->actor()->id, 'role' => 'owner']],
            [['document_id' => $this->doc($this->source())->id, 'evidence_kind' => 'press']],
        );
    }

    public function test_agency_bid_never_counts_as_agent_purchase(): void
    {
        $agent = $this->actor(['kind' => 'gallery']);
        $event = $this->ledger->record(
            ['event_type' => EventType::Agency, 'artist_id' => $this->artist()->id, 'event_date_start' => now()->subMonth()],
            [['actor_id' => $agent->id, 'role' => 'agent']],
            [['document_id' => $this->doc($this->source())->id, 'evidence_kind' => 'press']],
        );
        $this->ledger->accept($event, $this->editor());

        $profile = app(CollectorProfile::class)->build($agent);
        $this->assertSame(0, $profile['purchase_count']);
        $this->assertArrayHasKey('Bid or sale as agent', $profile['other_roles']->all());
    }

    public function test_gift_and_loan_preserve_wording(): void
    {
        $museum = $this->actor(['kind' => 'museum']);
        $donor = $this->actor(['kind' => 'foundation']);
        $doc = $this->doc($this->source(['family' => 'institutional']), ['article_type' => 'accession_record']);

        try {
            $this->ledger->record(
                ['event_type' => EventType::Gift, 'artist_id' => $this->artist()->id],
                [['actor_id' => $donor->id, 'role' => 'donor'], ['actor_id' => $museum->id, 'role' => 'recipient']],
                [['document_id' => $doc->id, 'evidence_kind' => 'institutional_record']],
            );
            $this->fail('Gift without wording should be refused');
        } catch (InvalidArgumentException) {
        }

        $gift = $this->ledger->record(
            ['event_type' => EventType::Gift, 'artist_id' => $this->artist()->id, 'preserved_wording' => 'Gift of the Halden Foundation, 2024'],
            [['actor_id' => $donor->id, 'role' => 'donor'], ['actor_id' => $museum->id, 'role' => 'recipient']],
            [['document_id' => $doc->id, 'evidence_kind' => 'institutional_record']],
        );
        $this->assertSame('Gift of the Halden Foundation, 2024', $gift->preserved_wording);
        $this->assertSame(0, app(CollectorProfile::class)->build($donor)['purchase_count']);
    }

    public function test_documented_appearance_is_flagged_for_staging_review_and_not_a_purchase(): void
    {
        $collector = $this->actor();
        $event = $this->ledger->record(
            ['event_type' => EventType::DocumentedAppearance, 'artist_id' => $this->artist()->id, 'identification_level' => 'probable'],
            [['actor_id' => $collector->id, 'role' => 'owner']],
            [['document_id' => $this->doc($this->source(['family' => 'architecture']), ['article_type' => 'feature'])->id, 'evidence_kind' => 'press']],
        );
        $this->assertSame(ReviewStatus::Pending, $event->review_status);
        $this->assertStringContainsString('staging', $event->review_reason);

        $this->ledger->accept($event, $this->editor());
        $profile = app(CollectorProfile::class)->build($collector);
        $this->assertSame(0, $profile['purchase_count']);
        $this->assertCount(1, $profile['holdings']);
    }

    public function test_pending_events_are_never_counted(): void
    {
        $collector = $this->actor();
        $this->ledger->record(
            ['event_type' => EventType::SelfReportedPurchase, 'artist_id' => $this->artist()->id, 'event_date_start' => now()->subMonth()],
            [['actor_id' => $collector->id, 'role' => 'buyer']],
            [['document_id' => $this->doc($this->source())->id, 'evidence_kind' => 'self_report']],
        );
        $this->assertSame(0, app(CollectorProfile::class)->build($collector)['purchase_count']);
    }

    public function test_only_editors_can_accept(): void
    {
        $event = $this->ledger->record(
            ['event_type' => EventType::SelfReportedPurchase, 'artist_id' => $this->artist()->id],
            [['actor_id' => $this->actor()->id, 'role' => 'buyer']],
            [['document_id' => $this->doc($this->source())->id, 'evidence_kind' => 'self_report']],
        );
        $this->expectException(InvalidArgumentException::class);
        $this->ledger->accept($event, User::factory()->create(['role' => 'reader']));
    }

    public function test_conflicting_dates_are_both_preserved(): void
    {
        $editor = $this->editor();
        $collector = $this->actor();
        $artist = $this->artist();
        $a = $this->acceptedPurchase($collector, $artist, $this->doc($this->source()), ['event_date_start' => '2023-03-01']);
        $b = $this->acceptedPurchase($collector, $artist, $this->doc($this->source()), ['event_date_start' => '2024-06-01']);

        $group = $this->ledger->linkContradiction($a, $b, $editor, 'Interview and catalogue disagree on year');

        $this->assertSame(2, Event::where('contradiction_group', $group)->count());
        $this->assertCount(1, $a->fresh()->contradictions());
    }

    public function test_revision_keeps_previous_value(): void
    {
        $editor = $this->editor();
        $event = $this->acceptedPurchase($this->actor(), $this->artist(), $this->doc($this->source()), ['event_date_start' => '2023-03-01']);
        $this->ledger->revise($event, ['event_date_start' => '2023-05-01'], 'Collector corrected date', $editor);

        $rev = $event->revisions()->where('reason', 'Collector corrected date')->first();
        $this->assertStringStartsWith('2023-03-01', $rev->before['event_date_start']);
        $this->assertStringStartsWith('2023-05-01', $rev->after['event_date_start']);
    }

    public function test_every_published_named_purchase_opens_to_evidence(): void
    {
        $this->acceptedPurchase($this->actor(), $this->artist(), $this->doc($this->source()));
        $unsupported = Event::published()
            ->whereIn('event_type', [EventType::SelfReportedPurchase->value, EventType::DealerReportedSale->value])
            ->whereDoesntHave('evidence', fn ($q) => $q->where('relation', 'supports'))
            ->count();
        $this->assertSame(0, $unsupported);
    }

    public function test_collector_profile_reports_counts_and_window(): void
    {
        $collector = $this->actor();
        $a = $this->artist();
        $b = $this->artist();
        $src = $this->source();
        $this->work($a); // ensure works exist
        $this->acceptedPurchase($collector, $a, $this->doc($src), ['event_date_start' => now()->subMonths(2)]);
        $this->acceptedPurchase($collector, $a, $this->doc($src), ['event_date_start' => now()->subMonths(1)]);
        $this->acceptedPurchase($collector, $b, $this->doc($src), ['event_date_start' => now()->subYears(3)]);
        $this->acceptedPurchase($collector, $b, $this->doc($src), ['event_date_start' => null, 'date_precision' => 'unknown']);

        $p = app(CollectorProfile::class)->build($collector, now()->subYear(), now());
        $this->assertSame(2, $p['purchase_count']);
        $this->assertSame(1, $p['undated_purchase_count']);
        $this->assertTrue($p['sparse']);
        $this->assertSame($a->id, $p['repeated_artists'][0]['artist']->id);
        $this->assertSame(2, $p['mediums'][0]['of']);
    }

    public function test_foundation_and_founder_are_separate_identities(): void
    {
        $founder = $this->actor(['name' => 'R. Founder']);
        $foundation = $this->actor(['name' => 'Founder Foundation', 'kind' => 'foundation', 'related_actor_id' => $founder->id]);
        $this->acceptedPurchase($foundation, $this->artist(), $this->doc($this->source()));

        $this->assertSame(0, app(CollectorProfile::class)->build($founder)['purchase_count']);
        $this->assertSame(1, app(CollectorProfile::class)->build($foundation)['purchase_count']);
    }
}
