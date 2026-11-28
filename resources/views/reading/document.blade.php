@extends('layouts.app')
@section('title', $document->title)
@section('content')
<p class="meta"><a href="{{ route('reading.source', $document->source) }}">{{ $document->source->name }}</a> @if($document->issue) · <a href="{{ route('reading.issue', [$document->source, $document->issue]) }}">{{ $document->issue->label }}</a>@endif</p>
<h1>{{ $document->title }}</h1>
<p class="lede">{{ $document->typeLabel() }} @if($document->writer) by <a href="{{ route('writers.show', $document->writer) }}">{{ $document->writer->name }}</a>@endif
 · published {{ $document->published_on?->format('j F Y') ?? 'date unknown' }} · first seen {{ $document->first_seen_at->format('j F Y') }} · {{ strtoupper($document->language) }}
 @foreach($document->flags() as $f)<span class="tag warn">{{ $f }}</span>@endforeach</p>
@if($document->url)<p><a class="btn ghost" href="{{ $document->url }}" target="_blank" rel="noopener">Open original ↗</a></p>@endif
@if($document->origin)<div class="notice info">Syndicated copy of <a href="{{ route('documents.show', $document->origin) }}">{{ $document->origin->title }}</a> ({{ $document->origin->source->name }}). It counts once, as the originating account.</div>@endif
@if($document->campaign)<div class="notice">Linked to a campaign by <a href="{{ route('collectors.show', $document->campaign) }}">{{ $document->campaign->name }}</a>.</div>@endif
@if($document->central_argument)<h2>Central argument</h2><p>{{ $document->central_argument }}</p>@endif
@if($document->summary)<p class="meta">{{ $document->summary }}</p>@endif
<h2>Artists</h2>
@foreach($document->artists as $a)<a href="{{ route('artists.show', $a) }}">{{ $a->display_name }}</a> <span class="tag">{{ str_replace('_',' ', $a->pivot->prominence) }}</span> @if($a->pivot->match_status === 'ambiguous')<span class="tag warn">match under review</span>@endif @endforeach
@if($document->claims->isNotEmpty())
<h2>Claims</h2>
<ul class="list">
@foreach($document->claims as $c)
  <li>{{ $c->claim_text }} <span class="tag">{{ $c->speaker_role }}</span> <span class="tag">{{ $c->stance }}</span>
    @if($c->label_term)<span class="tag accent">{{ $c->label_term }}</span>@endif
    @if($c->status !== 'accepted')<span class="tag warn">{{ str_replace('_',' ', $c->status) }}</span>@endif
    @if($c->excerpt && $document->source->may_display_excerpt)<blockquote>{{ $c->excerpt }}</blockquote>@endif
    @if($c->original_text)<div class="grid two"><blockquote lang="{{ $c->original_language }}">{{ $c->original_text }}</blockquote>@if($c->translation)<blockquote>{{ $c->translation }} <span class="meta">(translation)</span></blockquote>@endif</div>@endif
    @if($c->historical_comparisons)<div class="meta">Compares to: {{ implode(', ', $c->historical_comparisons) }}</div>@endif
    <div class="meta">Extracted by {{ $c->extracted_by }}{{ $c->extractor_version ? ' '.$c->extractor_version : '' }} from document version {{ $c->input_document_version }}</div>
  </li>
@endforeach
</ul>
@endif
@if($events->isNotEmpty())<h2>Ledger entries citing this item</h2><ul class="list">@foreach($events as $event)<li>@include('partials.event-line', ['event' => $event])</li>@endforeach</ul>@endif
@if($document->reprints->isNotEmpty())<h2>Reprints folded in</h2><ul class="list">@foreach($document->reprints as $r)<li>{{ $r->source->name }} · {{ $r->published_on?->format('j M Y') }}</li>@endforeach</ul>@endif
<h2>Your notes</h2>
@foreach($notes as $n)<div class="evidence">{{ $n->body }} <span class="meta">{{ $n->created_at->format('j M Y') }}</span></div>@endforeach
@include('partials.note-form', ['type' => 'document', 'id' => $document->id])
@endsection
