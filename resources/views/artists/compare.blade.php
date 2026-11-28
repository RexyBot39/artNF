@extends('layouts.app')
@section('title', 'Compare artists')
@section('content')
<h1>Compare artists</h1>
<form class="toolbar" method="get">
  @foreach(['a', 'b'] as $i => $k)
  <select name="{{ $k }}"><option value="">Choose…</option>@foreach($all as $a)<option value="{{ $a->id }}" @selected(($ids[$i] ?? null) === $a->id)>{{ $a->display_name }}</option>@endforeach</select>
  @endforeach
  <button class="ghost">Compare</button>
</form>
@if($columns->count() === 2)
<table>
<tr><th></th>@foreach($columns as $c)<th><a href="{{ route('artists.show', $c['artist']) }}">{{ $c['artist']->display_name }}</a></th>@endforeach</tr>
<tr><td>Based in · stage</td>@foreach($columns as $c)<td>{{ $c['artist']->based_in }} · {{ str_replace('_',' ', $c['artist']->career_stage) }}</td>@endforeach</tr>
<tr><td>First critical item in archive</td>@foreach($columns as $c)<td>{{ $c['first_in_archive']?->format('Y') ?? '—' }}</td>@endforeach</tr>
<tr><td>Original critical items</td>@foreach($columns as $c)<td>{{ $c['critical_items'] }} from {{ $c['writers'] }} writers, {{ $c['outlets'] }} outlets</td>@endforeach</tr>
<tr><td>Institutional events</td>@foreach($columns as $c)<td>{{ $c['institutional'] }}</td>@endforeach</tr>
<tr><td>Named collector purchases (published)</td>@foreach($columns as $c)<td>{{ $c['named_collectors'] }}</td>@endforeach</tr>
<tr><td>Auction lots</td>@foreach($columns as $c)<td>{{ $c['lots'] }}</td>@endforeach</tr>
<tr><td>Sell-through</td>@foreach($columns as $c)<td>{{ $c['sell_through']['rate'] !== null ? round($c['sell_through']['rate']*100).'%' : 'n/a' }} <span class="meta">({{ $c['sell_through']['sold'] }} sold / {{ $c['sell_through']['denominator'] }} known; {{ $c['sell_through']['withdrawn'] }} withdrawn, {{ $c['sell_through']['unknown'] }} unknown)</span></td>@endforeach</tr>
</table>
@else<p class="meta">Choose two artists.</p>@endif
@endsection
