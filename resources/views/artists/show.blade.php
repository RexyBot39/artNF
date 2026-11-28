@extends('layouts.app')
@section('title', $artist->display_name)
@section('content')
<h1>{{ $artist->display_name }}</h1>
<p class="lede">{{ $artist->lifeDates() }} · {{ $artist->based_in }} · {{ str_replace('_',' ', $artist->career_stage) }}
  @if($artist->ulan_id) · ULAN <a href="https://vocab.getty.edu/page/ulan/{{ $artist->ulan_id }}" target="_blank" rel="noopener">{{ $artist->ulan_id }}</a>@else · local ID <code>{{ $artist->local_id }}</code>@endif</p>
<div class="toolbar">
  @include('partials.watch-button', ['type' => 'artist', 'id' => $artist->id, 'watching' => $watching])
  <a class="btn ghost" href="{{ route('market', ['artist' => $artist->id]) }}">Market comparison</a>
  <a class="btn ghost" href="{{ route('artists.compare', ['a' => $artist->id]) }}">Compare with…</a>
</div>
@if($artist->aliases->isNotEmpty())<p class="meta">Also recorded as: @foreach($artist->aliases as $al){{ $al->alias }} <span class="tag">{{ $al->kind }}{{ $al->language ? ' · '.$al->language : '' }}</span>@endforeach</p>@endif
@if($artist->collectives->isNotEmpty())<p class="meta">Member of: @foreach($artist->collectives as $c)<a href="{{ route('artists.show', $c) }}">{{ $c->display_name }}</a>@endforeach</p>@endif
@if($artist->members->isNotEmpty())<p class="meta">Members: @foreach($artist->members as $m)<a href="{{ route('artists.show', $m) }}">{{ $m->display_name }}</a>@if(! $loop->last), @endif @endforeach</p>@endif

@if($artist->introduction)<h2>Introduction</h2><p style="font-family:var(--serif);font-size:1.05rem;max-width:70ch">{{ $artist->introduction }}</p>@endif

<div class="grid three" style="margin-top:1rem">
  <div class="card"><div class="stat-label">Critical reception</div><div class="stat">{{ $documents->count() }}</div><div class="meta">original items · {{ $why['distinct_writers'] }} writers in the past year · first in archive {{ $why['archive_first_on']?->format('Y') ?? '—' }}</div></div>
  <div class="card"><div class="stat-label">Institutional &amp; collection evidence</div><div class="stat">{{ $collectionEvidence->count() }}</div><div class="meta">published ledger entries</div></div>
  <div class="card"><div class="stat-label">Market depth</div><div class="stat">{{ $lots->where('status.value', '!=', 'upcoming')->count() }}</div>
    <div class="meta">auction lots · sell-through {{ $sellThrough['rate'] !== null ? round($sellThrough['rate'] * 100).'%' : 'n/a' }} of {{ $sellThrough['denominator'] }} known outcomes · {{ $sellThrough['withdrawn'] }} withdrawn · {{ $sellThrough['unknown'] }} unknown</div></div>
</div>
<p class="meta">These dimensions are deliberately kept apart; the observatory does not combine them into a reputation score.</p>

<h2>Why this artist is surfacing</h2>
<p>{{ $why['description'] }} {{ $why['documents']->count() }} item(s) in the past year from {{ $why['distinct_outlets'] }} outlet(s); discussion spans {{ $why['persisted_days'] }} days.</p>
@if($why['campaign_dominant'])<div class="notice">{{ round($why['campaign_share'] * 100) }}% of recent coverage traces to one campaign{{ $why['campaign_actor'] ? ' by '.$why['campaign_actor']->name : '' }}.</div>@endif
@if($why['stances']->isNotEmpty())<p class="meta">Critical stances: @foreach($why['stances'] as $s => $n)<span class="tag">{{ $s }} · {{ $n }}</span>@endforeach</p>@endif

<h2>Critical reception</h2>
<ul class="list">
@forelse($claims as $c)
  <li>{{ $c->claim_text }} <span class="tag">{{ $c->stance }}</span>@if($c->label_term)<span class="tag accent">{{ $c->label_term }}</span>@endif
    <div class="meta">{{ $c->writer?->name ?? 'Unsigned' }} ({{ $c->speaker_role }}), <a href="{{ route('documents.show', $c->document) }}">{{ $c->document->title }}</a>, {{ $c->document->source->name }}, {{ $c->document->published_on?->format('M Y') }}</div></li>
@empty<li class="meta">No extracted claims yet.</li>@endforelse
</ul>
@if($artist->movements->isNotEmpty())
<p class="meta">Grouped with: @foreach($artist->movements as $m)<a href="{{ route('movements.show', $m) }}">{{ $m->name }}</a> @if($m->pivot->artist_rejects_grouping)<span class="tag warn">artist rejects this grouping</span>@endif @endforeach</p>
@endif

<h2>Chronology</h2>
<div class="timeline">@foreach($chronology->take(40) as $item)<div><span class="when">{{ $item['date']->format('Y-m-d') }}</span> <span class="tag">{{ $item['kind'] }}</span> {{ $item['label'] }}</div>@endforeach</div>

<h2>Collection evidence</h2>
<ul class="list">@forelse($collectionEvidence as $event)<li>@include('partials.event-line', ['event' => $event])</li>@empty<li class="meta">None published.</li>@endforelse</ul>

<h2>Representation history</h2>
<ul class="list">@forelse($representation as $event)<li>@include('partials.event-line', ['event' => $event])</li>@empty<li class="meta">No representation changes recorded.</li>@endforelse</ul>

<h2>Auction results</h2>
@if($lots->isEmpty())<p class="meta">No auction history in the licensed archive. See primary-market milestones in <a href="{{ route('market', ['artist' => $artist->id]) }}">market comparison</a>.</p>@else
<table><tr><th>Date</th><th>House</th><th>Lot</th><th>Work</th><th class="num">Estimate</th><th class="num">Result</th></tr>
@foreach($lots as $lot)<tr><td>{{ $lot->sale->sale_date->format('Y-m-d') }}</td><td>{{ $lot->sale->house->name }}</td><td>{{ $lot->lot_number }}</td>
<td>{{ $lot->catalogued_title }}<div class="meta">{{ $lot->work?->editionText() }}{{ $lot->attribution_text ? ' · '.$lot->attribution_text : '' }}</div></td>
<td class="num">{{ $lot->money($lot->estimate_low) }}–{{ number_format((float)$lot->estimate_high) }}</td>
<td class="num">@if($lot->status->value === 'sold'){{ $lot->money($lot->price_with_premium) }}<div class="meta">hammer {{ number_format((float)$lot->hammer_price) }}</div>@else<span class="tag {{ $lot->status->value === 'bought_in' ? 'warn' : '' }}">{{ $lot->status->label() }}</span>@endif
@if($lot->correction_note)<div class="meta">Corrected: {{ $lot->correction_note }}</div>@endif</td></tr>@endforeach
</table>@endif

<h2>Annotated bibliography</h2>
<ul class="list">@foreach($documents as $doc)<li>@include('partials.doc-line', ['doc' => $doc])</li>@endforeach</ul>

<h2>Your notes</h2>
@foreach($notes as $n)<div class="evidence">@if($n->is_disagreement)<span class="tag warn">disagreement</span>@endif {{ $n->body }} <span class="meta">{{ $n->created_at->format('j M Y') }}{{ $n->investigation ? ' · '.$n->investigation : '' }}</span></div>@endforeach
@include('partials.note-form', ['type' => 'artist', 'id' => $artist->id])
@endsection
