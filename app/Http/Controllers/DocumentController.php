<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Event;
use App\Models\Note;

class DocumentController extends Controller
{
    public function show(Document $document)
    {
        $document->load(['source', 'writer', 'issue', 'origin.source', 'reprints.source', 'artists', 'campaign',
            'claims' => fn ($q) => $q->where('status', '!=', 'retracted')->with('artists', 'movements')]);
        $events = Event::whereHas('evidence', fn ($q) => $q->where('document_id', $document->id))
            ->with(['artist', 'work', 'participants.actor', 'evidence.document.source'])->get();
        $notes = Note::visibleTo(auth()->user())->where('notable_type', $document->getMorphClass())->where('notable_id', $document->id)->latest()->get();

        return view('reading.document', compact('document', 'events', 'notes'));
    }
}
