<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Models\Artist;
use App\Models\Event;
use App\Models\Lot;
use App\Models\Work;
use App\Services\MarketStats;
use Illuminate\Http\Request;

class MarketController extends Controller
{
    public function __invoke(Request $request, MarketStats $market)
    {
        $view = in_array($request->query('view'), ['auction', 'gallery', 'fair', 'asking', 'upcoming'], true) ? $request->query('view') : 'auction';
        $artist = $request->query('artist') ? Artist::find($request->integer('artist')) : null;
        $work = $request->query('work') ? Work::with('artist')->find($request->integer('work')) : null;

        $filters = $work ? $market->filtersForWork($work) : array_filter([
            'artist_id' => $artist?->id,
            'medium_category' => $request->query('medium'),
            'edition_type' => $request->query('edition'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'area_min' => $request->query('area_min') ? (float) $request->query('area_min') : null,
            'area_max' => $request->query('area_max') ? (float) $request->query('area_max') : null,
        ]);
        $filters['price_basis'] = $request->query('basis') === 'hammer' ? 'hammer' : 'premium';

        $result = $view === 'auction' ? $market->comparables($filters) : null;
        $repeats = ($view === 'auction' && ($artist || $work)) ? $market->repeatAppearances(($work?->artist_id) ?? $artist->id) : collect();

        $eventType = ['gallery' => EventType::DealerReportedSale, 'fair' => EventType::AnonymousReportedSale, 'asking' => EventType::AskingPrice][$view] ?? null;
        $events = $eventType ? Event::published()->with(['artist', 'work', 'participants.actor', 'evidence.document.source'])
            ->where(fn ($q) => $q->where('event_type', $eventType->value)
                ->when($view === 'fair', fn ($w) => $w->orWhere('price_basis', 'reported_range')))
            ->when($artist, fn ($q) => $q->where('artist_id', $artist->id))
            ->orderByDesc('event_date_start')->get() : collect();

        $upcoming = $view === 'upcoming' ? Lot::with(['sale.house', 'artist', 'work'])->where('status', 'upcoming')
            ->when($artist, fn ($q) => $q->where('artist_id', $artist->id))->get()->sortBy(fn ($l) => $l->sale->sale_date) : collect();

        $primaryMilestones = ($artist && $artist->lots()->count() === 0)
            ? $artist->events()->published()->with(['participants.actor', 'evidence.document.source', 'artist', 'work'])->whereIn('event_type', ['dealer_reported_sale', 'self_reported_purchase', 'anonymous_reported_sale', 'representation_change', 'institutional_acquisition'])->orderBy('event_date_start')->get()
            : collect();

        $artists = Artist::orderBy('sort_name')->get(['id', 'display_name']);
        $works = $artist ? $artist->works()->orderBy('year_start')->get() : collect();

        return view('market.index', compact('view', 'artist', 'work', 'filters', 'result', 'repeats', 'events', 'upcoming', 'primaryMilestones', 'artists', 'works'));
    }
}
