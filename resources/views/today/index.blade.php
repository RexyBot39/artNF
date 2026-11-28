@extends('layouts.app')
@section('title', 'Today')
@section('content')
<h1>Today</h1>
<p class="lede">What changed since {{ $brief['since']->format('l j F, H:i') }}. Items are dated by when the observatory first saw them; publication and event dates are shown alongside.</p>
<div class="toolbar">
  <div class="seg">
    <a class="{{ $scope === 'watchlist' ? 'on' : '' }}" href="{{ route('today', ['scope' => 'watchlist', 'days' => $days]) }}">My watchlist</a>
    <a class="{{ $scope === 'all' ? 'on' : '' }}" href="{{ route('today', ['scope' => 'all', 'days' => $days]) }}">Full landscape</a>
  </div>
  <div class="seg">
    @foreach([1 => 'Since yesterday', 7 => 'Past week', 30 => 'Past month'] as $d => $label)
      <a class="{{ $days === $d ? 'on' : '' }}" href="{{ route('today', ['scope' => $scope, 'days' => $d]) }}">{{ $label }}</a>
    @endforeach
  </div>
</div>
@if($scope === 'watchlist' && auth()->user()->watchlist()->count() === 0)
  <div class="notice info">Your watchlist is empty, so this view is empty too. Add artists or collectors from their pages, or switch to the full landscape.</div>
@endif

@php($sections = [
  'criticism' => ['Criticism', 'Reviews, essays and interviews. Reprints are folded into the original.'],
  'trade' => ['Trade reporting', 'Representation changes, reported sales and collector interviews.'],
  'architecture' => ['Architecture & design', 'Credited works, commissions, interiors and public art.'],
])
<div class="grid two">
@foreach($sections as $key => [$title, $hint])
  <section class="card">
    <h3>{{ $title }}</h3><p class="meta">{{ $hint }}</p>
    @if($brief[$key]->isEmpty())<p class="meta">Nothing new in this window.</p>@endif
    <ul class="list">@foreach($brief[$key] as $doc)<li>@include('partials.doc-line', ['doc' => $doc])</li>@endforeach</ul>
  </section>
@endforeach
  <section class="card">
    <h3>Emerging artists</h3><p class="meta">Entered the monitored archive in the last 30 days, by entry point.</p>
    @if($brief['emerging']->isEmpty())<p class="meta">No new entries.</p>@endif
    <ul class="list">
    @foreach($brief['emerging'] as $hit)
      <li><a href="{{ route('artists.show', $hit['artist']) }}"><strong>{{ $hit['artist']->display_name }}</strong></a>
        <span class="tag accent">{{ \App\Http\Controllers\ArtistController::PATHS[$hit['path']] }}</span>
        <div class="meta">{{ $hit['first_on']->format('j M Y') }} · {{ $hit['artist']->based_in }}</div></li>
    @endforeach
    </ul>
  </section>
</div>

<h2>Acquisitions &amp; disclosed purchases</h2>
@if($brief['acquisitions']->isEmpty())<p class="meta">No newly published ledger entries.</p>@endif
<ul class="list">@foreach($brief['acquisitions'] as $event)<li>@include('partials.event-line', ['event' => $event])</li>@endforeach</ul>

<div class="grid two">
<section>
<h2>Auction results</h2>
@if($brief['auctions']->isEmpty())<p class="meta">No new results.</p>@endif
<table>
@foreach($brief['auctions'] as $lot)
  <tr><td><a href="{{ route('artists.show', $lot->artist) }}">{{ $lot->artist->display_name }}</a><div class="meta">{{ $lot->catalogued_title }} · {{ $lot->sale->house->name }}, {{ $lot->sale->sale_date->format('j M') }}</div></td>
  <td class="num">{{ $lot->status->value === 'sold' ? $lot->money($lot->price_with_premium) : $lot->status->label() }}<div class="meta">est. {{ $lot->money($lot->estimate_low) }}–{{ number_format((float)$lot->estimate_high) }}</div></td></tr>
@endforeach
</table>
</section>
<section>
<h2>Upcoming</h2>
@if($brief['upcoming_lots']->isEmpty() && $brief['upcoming_events']->isEmpty())<p class="meta">Nothing scheduled.</p>@endif
<ul class="list">
@foreach($brief['upcoming_events'] as $e)
  <li><span class="tag">{{ $e->event_type->label() }}</span> <a href="{{ route('artists.show', $e->artist) }}">{{ $e->artist->display_name }}</a><div class="meta">{{ $e->dateText() }} · {{ $e->venue }}</div></li>
@endforeach
@foreach($brief['upcoming_lots'] as $lot)
  <li><span class="tag">Offered at auction</span> <a href="{{ route('artists.show', $lot->artist) }}">{{ $lot->artist->display_name }}</a>, <em>{{ $lot->catalogued_title }}</em>
    <div class="meta">{{ $lot->sale->house->name }} · {{ $lot->sale->sale_date->format('j M Y') }} · est. {{ $lot->money($lot->estimate_low) }}–{{ number_format((float)$lot->estimate_high) }} · an offer, not a transaction</div></li>
@endforeach
</ul>
</section>
</div>
@endsection
