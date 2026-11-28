@extends('layouts.app')
@section('title', $issue->label)
@section('content')
<p class="meta"><a href="{{ route('reading.source', $source) }}">{{ $source->name }}</a></p>
<h1>{{ $issue->label }}</h1>
<p class="lede">{{ $issue->period_start->format('j M') }} – {{ $issue->period_end->format('j M Y') }} · {{ $documents->count() }} indexed item(s)
 @if($issue->expected_item_count) of {{ $issue->expected_item_count }} in the table of contents @endif</p>
<div class="notice {{ $issue->coverage_status === 'complete' ? 'info' : '' }}"><strong>{{ $issue->coverageLabel() }}.</strong>
  @switch($issue->coverage_status)
    @case('quiet') The issue was checked and contained nothing in scope. @break
    @case('missed') Some items in the table of contents have not been indexed yet. @break
    @case('limited_access') Only metadata is available under current terms; arguments are editor summaries. @break
    @default {{ $issue->coverage_notes }}
  @endswitch
</div>
<div class="grid two">
  <div class="card"><h3>Featured artists</h3>
    @forelse($featured as $f)<a href="{{ route('artists.show', $f['artist']) }}">{{ $f['artist']->display_name }}</a> <span class="meta">({{ $f['items'] }})</span>@if(! $loop->last), @endif @empty<p class="meta">None.</p>@endforelse
  </div>
  <div class="card"><h3>Article types</h3>@foreach($types as $t => $n)<span class="tag">{{ \App\Models\Document::TYPES[$t] ?? $t }} · {{ $n }}</span>@endforeach</div>
</div>
<h2>Contents</h2>
<ul class="list">
@foreach($documents as $doc)
  <li>@include('partials.doc-line', ['doc' => $doc])
    @foreach($doc->claims->where('status', '!=', 'retracted')->take(2) as $c)<div class="evidence">{{ $c->claim_text }} @if($c->label_term)<span class="tag accent">{{ $c->label_term }} · {{ $c->stance }}</span>@endif @if($c->status !== 'accepted')<span class="tag warn">{{ str_replace('_',' ', $c->status) }}</span>@endif</div>@endforeach
    @if($doc->url)<div class="meta"><a href="{{ $doc->url }}" rel="noopener" target="_blank">Original ↗</a></div>@endif
  </li>
@endforeach
</ul>
@endsection
