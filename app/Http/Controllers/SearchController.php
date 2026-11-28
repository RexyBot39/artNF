<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Artist;
use App\Models\Claim;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Full-text search over documents and claims, plus name search over artists and actors. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if ($q === '') {
            return view('search.index', ['q' => $q, 'artists' => collect(), 'actors' => collect(), 'documents' => collect(), 'claims' => collect()]);
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $pg = DB::getDriverName() === 'pgsql';

        $artists = Artist::where('display_name', 'ilike', $like)->orWhereHas('aliases', fn ($a) => $a->where('alias', 'ilike', $like))->limit(20)->get();
        $actors = Actor::where('name', 'ilike', $like)->limit(20)->get();
        $documents = Document::with(['source', 'writer', 'artists'])->withCount('reprints')->original()->live()
            ->when($pg, fn ($b) => $b->whereRaw("to_tsvector('simple', coalesce(title,'') || ' ' || coalesce(central_argument,'') || ' ' || coalesce(summary,'')) @@ plainto_tsquery('simple', ?)", [$q])
                ->orWhere('title', 'ilike', $like), fn ($b) => $b->where('title', 'like', $like))
            ->orderByDesc('published_on')->limit(40)->get();
        $claims = Claim::with(['document.source', 'writer'])->where('status', '!=', 'retracted')
            ->when($pg, fn ($b) => $b->whereRaw("to_tsvector('simple', coalesce(claim_text,'') || ' ' || coalesce(label_term,'')) @@ plainto_tsquery('simple', ?)", [$q]),
                fn ($b) => $b->where('claim_text', 'like', $like))
            ->limit(40)->get();

        return view('search.index', compact('q', 'artists', 'actors', 'documents', 'claims'));
    }
}
