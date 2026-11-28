<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Artist;
use App\Models\Note;
use App\Services\CollectorProfile;
use Illuminate\Http\Request;

class CollectorController extends Controller
{
    public function index(Request $request)
    {
        $kind = $request->query('kind');
        $actors = Actor::query()
            ->whereNotIn('kind', ['auction_house', 'publisher', 'fair'])
            ->when($kind, fn ($q) => $q->where('kind', $kind))
            ->when($request->query('q'), fn ($q, $s) => $q->where('name', 'ilike', "%{$s}%"))
            ->when($request->boolean('cohort'), fn ($q) => $q->where('in_cohort', true))
            ->withCount(['events as published_events_count' => fn ($q) => $q->where('review_status', 'accepted')])
            ->orderByDesc('in_cohort')->orderBy('name')->get();

        return view('collectors.index', compact('actors', 'kind'));
    }

    public function show(Request $request, Actor $actor, CollectorProfile $profiles)
    {
        $window = in_array($request->query('window'), ['1', '3', '5', 'all'], true) ? $request->query('window') : '3';
        $from = $window === 'all' ? null : now()->subYears((int) $window);
        $profile = $profiles->build($actor, $from, now());
        $cohort = Actor::where('in_cohort', true)->get();
        $overlap = $profiles->overlap($actor, $cohort);
        $artistNames = Artist::whereIn('id', $overlap->flatMap(fn ($o) => $o['shared_artist_ids']))->pluck('display_name', 'id');
        $filter = $request->query('type');
        $watching = $request->user()->watchlist()->where('watchable_type', $actor->getMorphClass())->where('watchable_id', $actor->id)->exists();
        $notes = Note::visibleTo($request->user())->where('notable_type', $actor->getMorphClass())->where('notable_id', $actor->id)->latest()->get();

        return view('collectors.show', compact('actor', 'profile', 'overlap', 'artistNames', 'window', 'filter', 'watching', 'notes'));
    }
}
