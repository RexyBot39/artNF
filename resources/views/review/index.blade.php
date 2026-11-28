@extends('layouts.app')
@section('title', 'Review queue')
@section('content')
<h1>Review queue</h1>
<p class="lede">Nothing becomes public research until an editor accepts it. During the pilot every named purchase is reviewed here.</p>
<h2>Ledger entries ({{ $events->count() }})</h2>
<ul class="list">
@forelse($events as $event)
  <li>@include('partials.event-line', ['event' => $event])
    @if($event->review_reason)<div class="notice">{{ $event->review_reason }}</div>@endif
    @if($event->event_type->alwaysRequiresReview())<span class="tag warn">always reviewed in pilot</span>@endif
    <form method="post" action="{{ route('review.event', $event) }}" class="toolbar">@csrf
      <input name="reason" placeholder="Note or reason" style="min-width:260px">
      <button name="decision" value="accept">Accept</button>
      <button name="decision" value="dispute" class="ghost">Dispute</button>
      <button name="decision" value="retract" class="ghost">Retract</button>
    </form></li>
@empty<li class="meta">Queue clear.</li>@endforelse
</ul>
<h2>Conflicting accounts</h2>
@forelse($contradictions as $group => $evs)<div class="card" style="margin-bottom:.5rem"><span class="tag warn">{{ $group }}</span> @foreach($evs as $e){{ $e->artist?->display_name }} · {{ $e->event_type->label() }} · {{ $e->dateText() }} ({{ $e->review_status->value }})@if(! $loop->last) <strong>vs</strong> @endif @endforeach</div>@empty<p class="meta">None.</p>@endforelse
<h2>Ambiguous artist matches ({{ $mentions->count() }})</h2>
<ul class="list">@forelse($mentions as $m)<li><a href="{{ route('documents.show', $m->document) }}">{{ $m->document->title }}</a> ({{ $m->document->source->name }}) → <a href="{{ route('artists.show', $m->artist) }}">{{ $m->artist->display_name }}</a> <span class="meta">{{ $m->match_confidence }}</span>
  <form method="post" action="{{ route('review.mention', $m) }}" class="inline">@csrf<button name="decision" value="confirm">Confirm</button> <button name="decision" value="reject" class="ghost">Split / reject</button></form></li>@empty<li class="meta">None.</li>@endforelse</ul>
<h2>Claims awaiting review ({{ $claims->count() }})</h2>
<ul class="list">@forelse($claims as $c)<li>{{ $c->claim_text }} @if($c->label_term)<span class="tag accent">{{ $c->label_term }} · {{ $c->stance }}</span>@endif
  <div class="meta">{{ $c->writer?->name }}, {{ $c->document->source->name }} · extracted by {{ $c->extracted_by }}</div>
  <form method="post" action="{{ route('review.claim', $c) }}" class="inline">@csrf<button name="decision" value="accept">Accept</button> <button name="decision" value="retract" class="ghost">Retract</button></form></li>@empty<li class="meta">None.</li>@endforelse</ul>
<h2>Movement candidates</h2>
@forelse($movements as $m)<div><a href="{{ route('movements.show', $m) }}">{{ $m->name }}</a> <span class="tag">{{ $m->status }}</span> <span class="meta">{{ $m->claims_count }} claims</span></div>@empty<p class="meta">None.</p>@endforelse
<h2>Recent editorial actions</h2>
<table>@foreach($audit as $a)<tr><td class="meta">{{ $a->created_at->format('j M H:i') }}</td><td>{{ $a->action }}</td><td class="meta">{{ $a->subject_type }} #{{ $a->subject_id }}</td><td class="meta">{{ json_encode($a->details) }}</td></tr>@endforeach</table>
@endsection
