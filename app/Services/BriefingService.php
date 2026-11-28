<?php

namespace App\Services;

use App\Enums\EventType;
use App\Enums\LotStatus;
use App\Models\Document;
use App\Models\Event;
use App\Models\Lot;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Plan §1–2: "What changed since yesterday?" Based on when the app first saw a
 * record, with publication and event dates shown alongside. Reprints are
 * folded into their originating item so they never produce a second alert.
 */
class BriefingService
{
    public function __construct(private DiscoveryService $discovery) {}

    public function build(CarbonInterface $since, CarbonInterface $until, ?User $user = null, bool $watchlistOnly = false): array
    {
        $artistIds = $watchlistOnly && $user ? $user->watchedArtistIds() : null;
        $actorIds = $watchlistOnly && $user ? $user->watchedActorIds() : null;

        $docs = fn (array $families, ?array $types = null) => Document::query()
            ->with(['source', 'writer', 'artists'])
            ->withCount('reprints')
            ->original()->live()
            ->whereBetween('first_seen_at', [$since, $until])
            ->whereHas('source', fn ($q) => $q->whereIn('family', $families))
            ->when($types, fn ($q) => $q->whereIn('article_type', $types))
            ->when($artistIds !== null, fn ($q) => $q->whereHas('mentions', fn ($m) => $m->whereIn('artist_id', $artistIds)))
            ->orderByDesc('is_cover')->orderByDesc('published_on')
            ->limit(12)->get();

        $acquisitionTypes = [EventType::InstitutionalAcquisition, EventType::SelfReportedPurchase,
            EventType::DealerReportedSale, EventType::Gift, EventType::AnonymousReportedSale];

        $acquisitions = Event::published()
            ->with(['artist', 'work', 'participants.actor', 'evidence.document.source'])
            ->whereIn('event_type', array_map(fn ($t) => $t->value, $acquisitionTypes))
            ->whereBetween('first_seen_at', [$since, $until])
            ->when($artistIds !== null || $actorIds !== null, fn (Builder $q) => $q->where(fn ($w) => $w
                ->whereIn('artist_id', $artistIds ?? [])
                ->orWhereHas('participants', fn ($p) => $p->whereIn('actor_id', $actorIds ?? []))))
            ->orderByDesc('first_seen_at')->limit(12)->get();

        $auctions = Lot::with(['sale.house', 'artist', 'work'])
            ->whereIn('status', [LotStatus::Sold->value, LotStatus::BoughtIn->value])
            ->whereBetween('created_at', [$since, $until])
            ->when($artistIds !== null, fn ($q) => $q->whereIn('artist_id', $artistIds))
            ->limit(12)->get();

        $upcomingLots = Lot::with(['sale.house', 'artist'])
            ->where('status', LotStatus::Upcoming->value)
            ->whereHas('sale', fn ($q) => $q->where('sale_date', '>=', $until->toDateString()))
            ->when($artistIds !== null, fn ($q) => $q->whereIn('artist_id', $artistIds))
            ->limit(8)->get()->sortBy(fn ($l) => $l->sale->sale_date)->values();

        $upcomingEvents = Event::published()->with('artist')
            ->whereIn('event_type', [EventType::InstitutionalSoloShow->value, EventType::BiennialAppearance->value, EventType::AskingPrice->value])
            ->where('event_date_start', '>=', $until->toDateString())
            ->when($artistIds !== null, fn ($q) => $q->whereIn('artist_id', $artistIds))
            ->orderBy('event_date_start')->limit(8)->get();

        $emerging = collect($this->discovery->all($since->copy()->subDays(30), $until))
            ->flatten(1)
            ->when($artistIds !== null, fn ($c) => $c->filter(fn ($r) => in_array($r['artist']->id, $artistIds, true)))
            ->unique(fn ($r) => $r['artist']->id)->take(8)->values();

        return [
            'since' => $since,
            'until' => $until,
            'watchlist_only' => $watchlistOnly,
            'criticism' => $docs(['criticism', 'regional', 'general_press'], Document::CRITICAL_TYPES),
            'trade' => $docs(['trade'], null),
            'architecture' => $docs(['architecture']),
            'emerging' => $emerging,
            'acquisitions' => $acquisitions,
            'auctions' => $auctions,
            'upcoming_lots' => $upcomingLots,
            'upcoming_events' => $upcomingEvents,
        ];
    }
}
