@extends('layouts.app')
@section('title', 'Market comparison')
@section('content')
<h1>Market comparison</h1>
<p class="lede">Auction results, disclosed gallery sales, ranges reported at fairs and asking prices are kept in separate views. Amounts appear in their original currency; USD figures use the sale-day rate.</p>
<div class="toolbar"><div class="seg">
@foreach(['auction' => 'Auction results', 'gallery' => 'Disclosed gallery sales', 'fair' => 'Fair-reported ranges', 'asking' => 'Asking prices', 'upcoming' => 'Upcoming offers'] as $k => $l)
  <a class="{{ $view === $k ? 'on' : '' }}" href="{{ route('market', array_merge(request()->except('view'), ['view' => $k])) }}">{{ $l }}</a>
@endforeach
</div></div>
<form class="toolbar" method="get">
  <input type="hidden" name="view" value="{{ $view }}">
  <select name="artist" onchange="this.form.submit()"><option value="">Any artist</option>@foreach($artists as $a)<option value="{{ $a->id }}" @selected($artist?->id === $a->id)>{{ $a->display_name }}</option>@endforeach</select>
  @if($works->isNotEmpty())<select name="work"><option value="">Compare to a work…</option>@foreach($works as $w)<option value="{{ $w->id }}" @selected($work?->id === $w->id)>{{ $w->title }} ({{ $w->creation_date_text ?? $w->year_start }})</option>@endforeach</select>@endif
  @if($view === 'auction')
  <select name="medium"><option value="">Any medium</option>@foreach(['painting','sculpture','photography','works_on_paper','installation','video','textile','print'] as $m)<option value="{{ $m }}" @selected(request('medium') === $m)>{{ str_replace('_',' ', $m) }}</option>@endforeach</select>
  <select name="edition"><option value="">Unique or edition</option>@foreach(['unique','edition','impression'] as $e)<option value="{{ $e }}" @selected(request('edition') === $e)>{{ $e }}</option>@endforeach</select>
  <input type="date" name="from" value="{{ request('from') }}"> <input type="date" name="to" value="{{ request('to') }}">
  <select name="basis"><option value="premium">Price incl. premium</option><option value="hammer" @selected(request('basis') === 'hammer')>Hammer price</option></select>
  @endif
  <button class="ghost">Apply</button>
</form>
@if($work)<div class="notice info">Comparing to <strong>{{ $work->title }}</strong> — {{ $work->medium }}, {{ $work->dimensionsText() }}, {{ $work->editionText() }}. Comparables: same artist, medium category and edition type, surface area within ±50%.</div>@endif

@if($view === 'auction' && $result)
  @php($st = $result['sell_through'])
  <div class="grid three">
    <div class="card"><div class="stat-label">Sell-through</div><div class="stat">{{ $st['rate'] !== null ? round($st['rate'] * 100).'%' : 'n/a' }}</div><div class="meta">{{ $st['sold'] }} sold ÷ ({{ $st['sold'] }} sold + {{ $st['bought_in'] }} bought in). Excluded: {{ $st['withdrawn'] }} withdrawn, {{ $st['unknown'] }} unknown.</div></div>
    @if($result['stats'])
      <div class="card"><div class="stat-label">Median ({{ $result['price_basis'] === 'hammer' ? 'hammer' : 'incl. premium' }}, USD at sale-day rate)</div><div class="stat">${{ number_format($result['stats']['median_usd']) }}</div><div class="meta">n = {{ $result['stats']['n'] }} sold lots</div></div>
      <div class="card"><div class="stat-label">Range</div><div class="stat">${{ number_format($result['stats']['low_usd']) }} – ${{ number_format($result['stats']['high_usd']) }}</div><div class="meta">USD at sale-day rate</div></div>
    @else
      <div class="card" style="grid-column: span 2"><div class="stat-label">Sparse data</div><p>Only {{ $result['sold_count'] }} comparable sold lot(s). With fewer than {{ \App\Services\MarketStats::MIN_COMPARABLES_FOR_STATS }}, the observatory shows the individual results rather than a median or range, which would suggest more certainty than the evidence supports.</p></div>
    @endif
  </div>
  <h2>Lots</h2>
  <table><tr><th>Date</th><th>House · lot</th><th>Artist · work</th><th>Medium · size · edition</th><th class="num">Estimate</th><th class="num">Hammer</th><th class="num">With premium</th><th>Status</th></tr>
  @forelse($result['rows'] as $lot)
    <tr><td style="white-space:nowrap">{{ $lot->sale->sale_date->format('Y-m-d') }}</td><td>{{ $lot->sale->house->name }} · {{ $lot->lot_number }}</td>
    <td><a href="{{ route('artists.show', $lot->artist) }}">{{ $lot->artist->display_name }}</a><div class="meta">{{ $lot->catalogued_title }}{{ $lot->attribution_text ? ' · '.$lot->attribution_text : '' }}</div></td>
    <td class="meta">@if($lot->work){{ $lot->work->medium }} · {{ $lot->work->dimensionsText() }} · {{ $lot->work->editionText() }}@else Work not identified; excluded from repeat-sale matching @endif</td>
    <td class="num">{{ $lot->money($lot->estimate_low) }}–{{ number_format((float)$lot->estimate_high) }}</td>
    <td class="num">{{ $lot->money($lot->hammer_price) }}</td>
    <td class="num">{{ $lot->money($lot->price_with_premium) }}@if($lot->currency !== 'USD' && $lot->fx_to_usd && $lot->price_with_premium)<div class="meta">≈ ${{ number_format($lot->toUsd($lot->price_with_premium)) }} @ {{ (float) $lot->fx_to_usd }}</div>@endif</td>
    <td><span class="tag {{ $lot->status->value === 'sold' ? 'ok' : 'warn' }}">{{ $lot->status->label() }}</span>@if($lot->lot_url)<a href="{{ $lot->lot_url }}" target="_blank" rel="noopener">lot ↗</a>@endif
      @if($lot->correction_note)<div class="meta">Corrected: {{ $lot->correction_note }}</div>@endif</td></tr>
  @empty<tr><td colspan="8" class="meta">No comparable lots.</td></tr>@endforelse
  </table>
  @if($repeats->isNotEmpty())
  <h2>Repeat appearances</h2>
  <p class="meta">Only works identified reliably enough to link sales. Impressions of an edition are listed separately, never as repeats of one another.</p>
  @foreach($repeats as $group)<div class="card" style="margin-bottom:.5rem"><strong>{{ $group->first()->work->title }}</strong>
    @foreach($group as $l)<div class="meta">{{ $l->sale->sale_date->format('Y') }} · {{ $l->sale->house->name }} · {{ $l->status->label() }} {{ $l->status->value === 'sold' ? $l->money($l->price_with_premium) : '' }}</div>@endforeach</div>@endforeach
  @endif
@endif

@if(in_array($view, ['gallery', 'fair', 'asking']))
  @if($view === 'fair')<div class="notice info">Fair reports usually give ranges and anonymous buyers. These never contribute to named-buyer totals.</div>@endif
  @if($view === 'asking')<div class="notice info">Asking prices are offers, not transactions.</div>@endif
  <ul class="list">@forelse($events as $event)<li>@include('partials.event-line', ['event' => $event])</li>@empty<li class="meta">No published records.</li>@endforelse</ul>
@endif

@if($view === 'upcoming')
  <table><tr><th>Sale date</th><th>House</th><th>Artist · work</th><th class="num">Estimate</th></tr>
  @forelse($upcoming as $lot)<tr><td>{{ $lot->sale->sale_date->format('Y-m-d') }}</td><td>{{ $lot->sale->house->name }}</td><td>{{ $lot->artist->display_name }} · {{ $lot->catalogued_title }}</td><td class="num">{{ $lot->money($lot->estimate_low) }}–{{ number_format((float)$lot->estimate_high) }}</td></tr>@empty<tr><td colspan="4" class="meta">No upcoming lots.</td></tr>@endforelse
  </table>
@endif

@if($primaryMilestones->isNotEmpty())
  <h2>Primary-market milestones</h2>
  <p class="meta">{{ $artist->display_name }} has no auction history in the licensed archive. Known primary-market evidence:</p>
  <ul class="list">@foreach($primaryMilestones as $event)<li>@include('partials.event-line', ['event' => $event])</li>@endforeach</ul>
@endif
@endsection
