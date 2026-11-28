<?php

namespace App\Services;

use App\Enums\EventType;
use App\Models\Actor;
use App\Models\Event;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Plan §6: "What are they collecting?" Every percentage carries its count and
 * window. Only accepted, named purchases count; holdings are a separate view.
 */
class CollectorProfile
{
    public const SPARSE_THRESHOLD = 5;

    public function build(Actor $actor, ?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $events = Event::published()
            ->with(['artist', 'work', 'participants.actor', 'evidence.document.source'])
            ->whereHas('participants', fn ($q) => $q->where('actor_id', $actor->id))
            ->get();

        $purchases = $events->filter(fn (Event $e) => $e->event_type->isNamedPurchaseType()
            && $e->participants->contains(fn ($p) => $p->actor_id === $actor->id && $p->role === 'buyer'));

        $dated = $purchases->filter(fn (Event $e) => $e->event_date_start !== null);
        $windowed = $dated->filter(fn (Event $e) => (! $from || $e->event_date_start->gte($from)) && (! $to || $e->event_date_start->lte($to)));

        $holdings = $events->filter(fn (Event $e) => in_array($e->event_type, [EventType::DocumentedHolding, EventType::DocumentedAppearance], true)
            || ($e->event_type->isNamedPurchaseType() && $e->event_date_start === null));

        $roleEvents = $events->reject(fn (Event $e) => $purchases->contains($e) || $holdings->contains($e))
            ->groupBy(fn (Event $e) => $e->event_type->label());

        return [
            'actor' => $actor,
            'window' => ['from' => $from, 'to' => $to],
            'purchases' => $windowed->sortByDesc('event_date_start')->values(),
            'purchase_count' => $windowed->count(),
            'undated_purchase_count' => $purchases->count() - $dated->count(),
            'repeated_artists' => $this->repeatedArtists($windowed),
            'mediums' => $this->shares($windowed, fn (Event $e) => $e->work?->medium_category ?? 'unspecified'),
            'holdings' => $holdings->values(),
            'other_roles' => $roleEvents,
            'sparse' => $windowed->count() < self::SPARSE_THRESHOLD,
            'related' => $actor->related ? collect([$actor->related]) : collect(),
            'related_from' => $actor->relatedFrom,
        ];
    }

    /** Artists bought more than once in the window, with dates. */
    private function repeatedArtists(Collection $purchases): Collection
    {
        return $purchases->groupBy('artist_id')
            ->filter(fn ($g) => $g->count() > 1)
            ->map(fn ($g) => ['artist' => $g->first()->artist, 'count' => $g->count(), 'dates' => $g->map->dateText()->all()])
            ->sortByDesc('count')->values();
    }

    /** @return Collection<int, array{key: string, count: int, of: int, share: float}> */
    private function shares(Collection $items, callable $key): Collection
    {
        $total = $items->count();

        return $items->groupBy($key)->map(fn ($g, $k) => [
            'key' => (string) $k, 'count' => $g->count(), 'of' => $total, 'share' => $total ? round($g->count() / $total, 3) : 0,
        ])->sortByDesc('count')->values();
    }

    /**
     * Artists that appear in both actors' accepted named purchases or holdings.
     *
     * @return Collection<int, array{actor: Actor, shared_artists: Collection}>
     */
    public function overlap(Actor $actor, iterable $others): Collection
    {
        $mine = $this->collectedArtistIds($actor);

        return collect($others)->reject(fn (Actor $o) => $o->id === $actor->id)
            ->map(function (Actor $o) use ($mine) {
                $shared = array_values(array_intersect($mine, $this->collectedArtistIds($o)));

                return ['actor' => $o, 'shared_artist_ids' => $shared, 'count' => count($shared)];
            })
            ->filter(fn ($r) => $r['count'] > 0)
            ->sortByDesc('count')->values();
    }

    /** @return int[] */
    public function collectedArtistIds(Actor $actor): array
    {
        $types = [EventType::SelfReportedPurchase->value, EventType::DealerReportedSale->value, EventType::DocumentedHolding->value];

        return Event::published()
            ->whereIn('event_type', $types)
            ->whereHas('participants', fn ($q) => $q->where('actor_id', $actor->id)->whereIn('role', ['buyer', 'owner']))
            ->distinct()->pluck('artist_id')->filter()->values()->all();
    }
}
