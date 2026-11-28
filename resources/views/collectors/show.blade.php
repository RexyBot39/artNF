@extends('layouts.app')
@section('title', $actor->name)
@section('content')
<p class="meta"><a href="{{ route('collectors.index') }}">Collectors &amp; dealers</a></p>
<h1>{{ $actor->name }}</h1>
<p class="lede">{{ $actor->kindLabel() }} · {{ $actor->based_in }} @if($actor->in_cohort) · followed because: {{ $actor->followed_because }}@endif</p>
<div class="toolbar">@include('partials.watch-button', ['type' => 'actor', 'id' => $actor->id, 'watching' => $watching])
  <div class="seg">@foreach(['1' => '1 year', '3' => '3 years', '5' => '5 years', 'all' => 'All dated'] as $w => $l)<a class="{{ $window === $w ? 'on' : '' }}" href="{{ route('collectors.show', [$actor, 'window' => $w]) }}">{{ $l }}</a>@endforeach</div></div>
@if($profile['related']->isNotEmpty() || $profile['related_from']->isNotEmpty())
  <p class="meta">Related but separate records:
  @foreach($profile['related'] as $r)<a href="{{ route('collectors.show', $r) }}">{{ $r->name }}</a> ({{ $r->kindLabel() }}{{ $actor->relationship_to_related ? ', '.$actor->relationship_to_related : '' }}) @endforeach
  @foreach($profile['related_from'] as $r)<a href="{{ route('collectors.show', $r) }}">{{ $r->name }}</a> ({{ $r->kindLabel() }}{{ $r->relationship_to_related ? ', '.$r->relationship_to_related : '' }}) @endforeach
  — totals are never merged.</p>
@endif

<h2>What are they collecting?</h2>
<p><strong>{{ $profile['purchase_count'] }}</strong> identifiable, published purchase(s)
  {{ $window === 'all' ? 'with a known date' : 'dated within the past '.$window.' year(s)' }}.
  @if($profile['undated_purchase_count']) {{ $profile['undated_purchase_count'] }} more without a date appear under holdings.@endif</p>
@if($profile['sparse'])<div class="notice">This is a sparse record. {{ $actor->name }} has disclosed little that the observatory can verify, so patterns below rest on very few purchases.</div>@endif
<div class="grid two">
  <div class="card"><h3>Repeated artists</h3>
    @forelse($profile['repeated_artists'] as $r)<div><a href="{{ route('artists.show', $r['artist']) }}">{{ $r['artist']->display_name }}</a> — {{ $r['count'] }} purchases ({{ implode(', ', $r['dates']) }})</div>@empty<p class="meta">No artist bought more than once in this window.</p>@endforelse
  </div>
  <div class="card"><h3>By medium</h3>
    @forelse($profile['mediums'] as $m)<div>{{ str_replace('_',' ', $m['key']) }}: {{ round($m['share'] * 100) }}% <span class="meta">({{ $m['count'] }} of {{ $m['of'] }} purchases)</span></div>@empty<p class="meta">No dated purchases.</p>@endforelse
  </div>
</div>

<h2>Disclosed purchases</h2>
<ul class="list">@forelse($profile['purchases'] as $event)<li>@include('partials.event-line', ['event' => $event])</li>@empty<li class="meta">None in this window.</li>@endforelse</ul>

<h2>Holdings and appearances</h2>
<p class="meta">Catalogue listings, documented appearances and undated purchases. A holding records that a work was in the collection as of a date; it does not say how or when it was acquired.</p>
<ul class="list">@forelse($profile['holdings'] as $event)<li>@include('partials.event-line', ['event' => $event])</li>@empty<li class="meta">None.</li>@endforelse</ul>

@foreach($profile['other_roles'] as $label => $events)
<h2>{{ $label }}</h2>
<ul class="list">@foreach($events as $event)<li>@include('partials.event-line', ['event' => $event])</li>@endforeach</ul>
@endforeach

<h2>Overlap with other followed collections</h2>
@forelse($overlap as $o)<div><a href="{{ route('collectors.show', $o['actor']) }}">{{ $o['actor']->name }}</a> — {{ $o['count'] }} shared artist(s): <span class="meta">{{ collect($o['shared_artist_ids'])->map(fn ($id) => $artistNames[$id] ?? $id)->implode(', ') }}</span></div>@empty<p class="meta">No shared artists among published records.</p>@endforelse

<h2>Your notes</h2>
@foreach($notes as $n)<div class="evidence">{{ $n->body }} <span class="meta">{{ $n->created_at->format('j M Y') }}</span></div>@endforeach
@include('partials.note-form', ['type' => 'actor', 'id' => $actor->id])
@endsection
