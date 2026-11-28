<?php

namespace Tests\Support;

use App\Enums\EventType;
use App\Models\Actor;
use App\Models\Artist;
use App\Models\AuctionSale;
use App\Models\Document;
use App\Models\Event;
use App\Models\Lot;
use App\Models\Source;
use App\Models\User;
use App\Models\Work;
use App\Models\Writer;
use App\Services\LedgerService;
use Illuminate\Support\Str;

trait BuildsFixtures
{
    protected function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    protected function source(array $attrs = []): Source
    {
        $name = $attrs['name'] ?? 'Test Outlet '.Str::random(4);

        return Source::create($attrs + [
            'name' => $name, 'slug' => Str::slug($name), 'family' => 'criticism',
            'rights_status' => 'licensed', 'access_depth' => 'full_text',
            'may_process_text' => true, 'may_display_excerpt' => true,
        ])->refresh();
    }

    protected function artist(array $attrs = []): Artist
    {
        return Artist::create($attrs + ['display_name' => 'Artist '.Str::random(5)])->refresh();
    }

    protected function actor(array $attrs = []): Actor
    {
        return Actor::create($attrs + ['name' => 'Actor '.Str::random(5), 'kind' => 'individual']);
    }

    protected function work(Artist $artist, array $attrs = []): Work
    {
        return Work::create($attrs + ['artist_id' => $artist->id, 'title' => 'Untitled '.Str::random(3),
            'medium_category' => 'painting', 'height_cm' => 100, 'width_cm' => 100])->refresh();
    }

    protected function doc(Source $source, array $attrs = [], array $mentions = []): Document
    {
        $doc = Document::create($attrs + [
            'source_id' => $source->id, 'title' => 'Item '.Str::random(5), 'article_type' => 'review',
            'published_on' => now()->subDays(3), 'first_seen_at' => now()->subDays(1),
        ]);
        foreach ($mentions as $artistId => $prominence) {
            $doc->mentions()->create(['artist_id' => $artistId, 'prominence' => $prominence]);
        }

        return $doc;
    }

    protected function writer(?string $name = null): Writer
    {
        return Writer::create(['name' => $name ?? 'Writer '.Str::random(5)]);
    }

    protected function acceptedPurchase(Actor $buyer, Artist $artist, Document $evidence, array $attrs = []): Event
    {
        $ledger = app(LedgerService::class);
        $event = $ledger->record(
            $attrs + ['event_type' => EventType::SelfReportedPurchase, 'artist_id' => $artist->id,
                'event_date_start' => now()->subMonths(2), 'date_precision' => 'month'],
            [['actor_id' => $buyer->id, 'role' => 'buyer']],
            [['document_id' => $evidence->id, 'evidence_kind' => 'self_report']],
        );

        return $ledger->accept($event, $this->editor());
    }

    protected function lot(Artist $artist, string $status, ?float $premium = null, array $attrs = [], ?AuctionSale $sale = null): Lot
    {
        $sale ??= AuctionSale::create([
            'house_actor_id' => $this->actor(['kind' => 'auction_house'])->id,
            'title' => 'Contemporary Sale', 'sale_date' => $attrs['sale_date'] ?? now()->subMonths(1),
        ]);
        unset($attrs['sale_date']);

        return Lot::create($attrs + [
            'auction_sale_id' => $sale->id, 'lot_number' => (string) random_int(1, 99999),
            'artist_id' => $artist->id, 'catalogued_title' => 'Lot', 'currency' => 'USD',
            'status' => $status, 'price_with_premium' => $premium, 'hammer_price' => $premium ? $premium / 1.25 : null,
        ]);
    }
}
