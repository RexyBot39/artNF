<?php

namespace App\Http\Controllers;

use App\Models\Source;
use App\Models\SourceIssue;

class ReadingRoomController extends Controller
{
    public function index()
    {
        $sources = Source::withCount(['documents', 'issues'])
            ->with(['issues' => fn ($q) => $q->orderByDesc('period_end')->limit(3)])
            ->whereIn('rights_status', ['licensed', 'negotiating'])
            ->orderBy('family')->orderBy('name')->get()->groupBy('family');

        return view('reading.index', compact('sources'));
    }

    public function source(Source $source)
    {
        $issues = $source->issues()->withCount('documents')->orderByDesc('period_end')->get();
        $unissued = $source->documents()->whereNull('source_issue_id')->with(['writer', 'artists', 'source'])->withCount('reprints')
            ->orderByDesc('published_on')->limit(30)->get();

        return view('reading.source', compact('source', 'issues', 'unissued'));
    }

    public function issue(Source $source, SourceIssue $issue)
    {
        abort_unless($issue->source_id === $source->id, 404);
        $documents = $issue->documents()->with(['writer', 'artists', 'source', 'claims'])->withCount('reprints')
            ->orderByDesc('is_cover')->orderBy('published_on')->get();

        $featured = $documents->flatMap->artists->groupBy('id')
            ->map(fn ($g) => ['artist' => $g->first(), 'items' => $g->count()])->sortByDesc('items')->values();
        $types = $documents->countBy('article_type');

        return view('reading.issue', compact('source', 'issue', 'documents', 'featured', 'types'));
    }
}
