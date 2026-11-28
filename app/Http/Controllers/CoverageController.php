<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Source;
use App\Models\Writer;
use App\Services\CoverageService;
use Illuminate\Http\Request;

class CoverageController extends Controller
{
    public function __invoke(Request $request, CoverageService $coverage)
    {
        $window = in_array((int) $request->query('window'), [30, 90, 365], true) ? (int) $request->query('window') : 90;
        $to = now();
        $from = $to->copy()->subDays($window);

        $artistIds = array_map('intval', (array) $request->query('artists', []));
        if (! $artistIds) {
            $artistIds = \DB::table('document_mentions')->join('documents', 'documents.id', '=', 'document_mentions.document_id')
                ->whereNull('documents.origin_document_id')
                ->whereBetween('documents.published_on', [$from->toDateString(), $to->toDateString()])
                ->groupBy('artist_id')->orderByRaw('count(*) desc')->limit(8)->pluck('artist_id')->all();
        }
        $artists = Artist::whereIn('id', $artistIds)->get()->keyBy('id');
        $rows = $coverage->compareArtists($artistIds, $from, $to)->sortByDesc('weighted')->values();
        $sources = Source::all()->keyBy('id');
        $output = $coverage->outletOutput($from, $to);

        $writerIds = Writer::whereHas('documents', fn ($q) => $q->whereBetween('published_on', [$from->toDateString(), $to->toDateString()]))->limit(10)->pluck('id')->all();
        $writers = Writer::whereIn('id', $writerIds)->get()->keyBy('id');
        $writerRows = $coverage->compareWriters($writerIds, $from, $to)->sortByDesc('total');
        $regional = $coverage->coverageByRegionAndLanguage($from, $to);
        $allArtists = Artist::orderBy('sort_name')->get(['id', 'display_name']);

        return view('coverage.index', compact('window', 'rows', 'artists', 'sources', 'output', 'writers', 'writerRows', 'regional', 'allArtists', 'artistIds'));
    }
}
