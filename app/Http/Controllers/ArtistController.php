<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Note;
use App\Services\DiscoveryService;
use App\Services\MarketStats;
use Illuminate\Http\Request;

class ArtistController extends Controller
{
    public const PATHS = [
        'first_critical_attention' => 'First critical attention',
        'institutional_recognition' => 'Institutional recognition',
        'new_market_evidence' => 'New market evidence',
        'late_career_rediscovery' => 'Late-career rediscovery',
    ];

    public function index(Request $request, DiscoveryService $discovery)
    {
        $path = array_key_exists($request->query('path'), self::PATHS) ? $request->query('path') : 'first_critical_attention';
        $period = in_array((int) $request->query('period'), [30, 90, 365, 1095], true) ? (int) $request->query('period') : 365;
        $filters = $request->only(['region', 'career_stage', 'medium']);
        $to = now();
        $from = $to->copy()->subDays($period);

        $hits = match ($path) {
            'institutional_recognition' => $discovery->institutionalRecognition($from, $to, $filters),
            'new_market_evidence' => $discovery->newMarketEvidence($from, $to, $filters),
            'late_career_rediscovery' => $discovery->lateCareerRediscovery($from, $to, $filters),
            default => $discovery->firstCriticalAttention($from, $to, $filters),
        };
        $hits = $hits->map(fn ($h) => $h + ['why' => $discovery->whySurfaced($h['artist'], $from)]);

        $q = $request->query('q');
        $all = Artist::query()
            ->when($q, fn ($b) => $b->where(fn ($w) => $w->where('display_name', 'ilike', "%{$q}%")
                ->orWhereHas('aliases', fn ($a) => $a->where('alias', 'ilike', "%{$q}%"))))
            ->withCount(['mentions', 'lots', 'events'])->orderBy('sort_name')->get();

        $regions = Artist::whereNotNull('region')->distinct()->orderBy('region')->pluck('region');
        $paths = self::PATHS;

        return view('artists.index', compact('hits', 'path', 'period', 'filters', 'all', 'regions', 'paths', 'q'));
    }

    public function show(Artist $artist, DiscoveryService $discovery, MarketStats $market)
    {
        $artist->load(['aliases', 'members', 'collectives', 'movements', 'works']);
        $documents = $artist->documents()->with(['source', 'writer'])->withCount('reprints')
            ->where('retracted', false)->whereNull('origin_document_id')->orderByDesc('published_on')->get();
        $claims = $artist->claims()->with(['writer', 'document.source'])->where('status', '!=', 'retracted')->get()
            ->sortByDesc(fn ($c) => $c->document->published_on)->values();
        $events = $artist->events()->published()->with(['work', 'participants.actor', 'evidence.document.source', 'artist'])
            ->orderByDesc('event_date_start')->get();
        $lots = $artist->lots()->with(['sale.house', 'work'])->get()->sortByDesc(fn ($l) => $l->sale->sale_date)->values();
        $sellThrough = $market->sellThrough($lots);
        $why = $discovery->whySurfaced($artist, now()->subYear());

        $chronology = collect()
            ->concat($events->map(fn ($e) => ['date' => $e->event_date_start, 'label' => $e->event_type->label().($e->venue ? ' — '.$e->venue : ''), 'kind' => 'event']))
            ->concat($documents->filter(fn ($d) => in_array($d->article_type, ['review', 'interview', 'profile', 'essay']) && $d->published_on)
                ->map(fn ($d) => ['date' => $d->published_on, 'label' => $d->typeLabel().' in '.$d->source->name, 'kind' => 'press']))
            ->concat($lots->filter(fn ($l) => $l->status->value !== 'upcoming')->map(fn ($l) => ['date' => $l->sale->sale_date, 'label' => 'Auction: '.$l->status->label().' at '.$l->sale->house->name, 'kind' => 'market']))
            ->filter(fn ($i) => $i['date'])->sortByDesc('date')->values();

        $representation = $events->filter(fn ($e) => $e->event_type->value === 'representation_change');
        $collectionEvidence = $events->filter(fn ($e) => in_array($e->event_type->value, ['institutional_acquisition', 'gift', 'loan', 'documented_holding', 'self_reported_purchase', 'dealer_reported_sale']));
        $watching = auth()->user()->watchlist()->where('watchable_type', $artist->getMorphClass())->where('watchable_id', $artist->id)->exists();
        $notes = Note::visibleTo(auth()->user())->where('notable_type', $artist->getMorphClass())->where('notable_id', $artist->id)->latest()->get();

        return view('artists.show', compact('artist', 'documents', 'claims', 'events', 'lots', 'sellThrough', 'why', 'chronology', 'representation', 'collectionEvidence', 'watching', 'notes'));
    }

    public function compare(Request $request, MarketStats $market, DiscoveryService $discovery)
    {
        $ids = array_slice(array_filter(array_map('intval', [$request->query('a'), $request->query('b')])), 0, 2);
        $artists = Artist::whereIn('id', $ids)->get();
        $columns = $artists->map(function (Artist $a) use ($market, $discovery) {
            $lots = $a->lots()->with('sale')->get();
            $why = $discovery->whySurfaced($a);

            return [
                'artist' => $a,
                'critical_items' => $why['documents']->count(),
                'writers' => $why['distinct_writers'],
                'outlets' => $why['distinct_outlets'],
                'first_in_archive' => $why['archive_first_on'],
                'institutional' => $a->events()->published()->whereIn('event_type', ['institutional_acquisition', 'institutional_solo_show', 'residency', 'biennial_appearance'])->count(),
                'named_collectors' => $a->events()->published()->whereIn('event_type', ['self_reported_purchase', 'dealer_reported_sale'])->count(),
                'lots' => $lots->count(),
                'sell_through' => $market->sellThrough($lots),
            ];
        });
        $all = Artist::orderBy('sort_name')->get(['id', 'display_name']);

        return view('artists.compare', compact('columns', 'all', 'ids'));
    }
}
