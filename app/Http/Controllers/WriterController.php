<?php

namespace App\Http\Controllers;

use App\Models\Writer;

class WriterController extends Controller
{
    public function show(Writer $writer)
    {
        $documents = $writer->documents()->with(['source', 'artists'])->withCount('reprints')->whereNull('origin_document_id')->orderByDesc('published_on')->get();
        $claims = $writer->claims()->with(['document.source', 'artists', 'movements'])->where('status', '!=', 'retracted')->get()
            ->sortBy(fn ($c) => $c->document->published_on)->values();
        // Vocabulary through time: label terms by year of use.
        $vocabulary = $claims->filter(fn ($c) => $c->label_term)
            ->groupBy(fn ($c) => $c->document->published_on?->format('Y') ?? 'undated')
            ->map(fn ($g) => $g->map(fn ($c) => ['term' => $c->label_term, 'stance' => $c->stance])->unique('term')->values());

        return view('movements.writer', compact('writer', 'documents', 'claims', 'vocabulary'));
    }
}
