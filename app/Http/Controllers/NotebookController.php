<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Artist;
use App\Models\Document;
use App\Models\Event;
use App\Models\Movement;
use App\Models\Note;
use App\Models\WatchlistItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotebookController extends Controller
{
    /** Morph aliases a note or watchlist entry may point to. */
    private const TYPES = [
        'artist' => Artist::class, 'actor' => Actor::class, 'document' => Document::class,
        'event' => Event::class, 'movement' => Movement::class,
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $notes = $user->notes()->with('notable')->latest()->get();
        $investigations = $notes->groupBy(fn ($n) => $n->investigation ?: 'Unfiled');
        $watch = $user->watchlist()->with('watchable')->get();
        $searches = $user->savedSearches()->latest()->get();

        return view('notebook.index', compact('investigations', 'watch', 'searches'));
    }

    public function storeNote(Request $request)
    {
        $data = $request->validate([
            'body' => 'required|string|max:10000',
            'notable_type' => 'nullable|in:'.implode(',', array_keys(self::TYPES)),
            'notable_id' => 'nullable|integer',
            'investigation' => 'nullable|string|max:120',
            'is_disagreement' => 'nullable|boolean',
        ]);
        $class = isset($data['notable_type']) ? self::TYPES[$data['notable_type']] : null;
        if ($class) {
            $class::findOrFail($data['notable_id']);
        }
        $request->user()->notes()->create([
            'body' => $data['body'],
            'notable_type' => $class ? (new $class)->getMorphClass() : null,
            'notable_id' => $class ? $data['notable_id'] : null,
            'investigation' => $data['investigation'] ?? null,
            'is_disagreement' => (bool) ($data['is_disagreement'] ?? false),
            'is_private' => true,
        ]);

        return back()->with('status', 'Note saved privately.');
    }

    public function destroyNote(Request $request, Note $note)
    {
        abort_unless($note->user_id === $request->user()->id, 403);
        $note->delete();

        return back()->with('status', 'Note deleted.');
    }

    public function toggleWatch(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:artist,actor', 'id' => 'required|integer']);
        $class = self::TYPES[$data['type']];
        $class::findOrFail($data['id']);
        $attrs = ['user_id' => $request->user()->id, 'watchable_type' => (new $class)->getMorphClass(), 'watchable_id' => $data['id']];
        $existing = WatchlistItem::where($attrs)->first();
        $existing ? $existing->delete() : WatchlistItem::create($attrs);

        return back()->with('status', $existing ? 'Removed from watchlist.' : 'Added to watchlist.');
    }

    public function saveSearch(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'query' => 'required|string|max:500']);
        $request->user()->savedSearches()->create($data);

        return back()->with('status', 'Search saved.');
    }

    /** Bibliography and dated dossier export, as Markdown. */
    public function export(Request $request)
    {
        $user = $request->user();
        $investigation = $request->query('investigation');
        $notes = $user->notes()->with('notable')
            ->when($investigation, fn ($q) => $q->where('investigation', $investigation))
            ->orderBy('created_at')->get();

        $docIds = $notes->filter(fn ($n) => $n->notable instanceof Document)->pluck('notable_id');
        $artistIds = $notes->filter(fn ($n) => $n->notable instanceof Artist)->pluck('notable_id');
        $docs = Document::with(['source', 'writer'])
            ->where(fn ($q) => $q->whereIn('id', $docIds)
                ->orWhereHas('mentions', fn ($m) => $m->whereIn('artist_id', $artistIds)->whereIn('prominence', ['cover', 'substantial', 'interview_subject'])))
            ->whereNull('origin_document_id')->orderBy('published_on')->get();

        $title = $investigation ?: 'Research notebook';
        $md = "# {$title}\n\nExported ".now()->format('j F Y H:i')." by {$user->name}. Private research notes — not for publication.\n\n## Notes\n\n";
        foreach ($notes as $n) {
            $subject = $n->notable ? class_basename($n->notable).': '.($n->notable->display_name ?? $n->notable->name ?? $n->notable->title ?? '#'.$n->notable_id) : 'General';
            $md .= '- **'.$n->created_at->format('Y-m-d')."** ({$subject})".($n->is_disagreement ? ' _[disagreement]_' : '').' — '.str_replace("\n", ' ', $n->body)."\n";
        }
        $md .= "\n## Bibliography\n\n";
        foreach ($docs as $d) {
            $md .= '- '.($d->writer?->name ? $d->writer->name.'. ' : '')."“{$d->title}.” _{$d->source->name}_, ".($d->published_on?->format('j F Y') ?? 'n.d.').'.'.($d->url ? " {$d->url}" : '')."\n";
        }

        return response($md, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($title).'-'.now()->format('Ymd').'.md"',
        ]);
    }
}
