@extends('layouts.app')
@section('title', 'Artists')
@section('content')
<h1>Artists</h1>
<p class="lede">Find artists by how they entered the monitored archive. “First” always means first in this archive, not a historical origin. Critical, institutional and market signals are kept separate; there is no overall score.</p>
<form class="toolbar" method="get">
  <div class="seg">@foreach($paths as $k => $label)<a class="{{ $path === $k ? 'on' : '' }}" href="{{ route('artists.index', array_merge(request()->except('path'), ['path' => $k])) }}">{{ $label }}</a>@endforeach</div>
  <input type="hidden" name="path" value="{{ $path }}">
  <select name="period">@foreach([30 => '30 days', 90 => '90 days', 365 => '1 year', 1095 => '3 years'] as $d => $l)<option value="{{ $d }}" @selected($period === $d)>{{ $l }}</option>@endforeach</select>
  <select name="region"><option value="">All regions</option>@foreach($regions as $r)<option @selected(($filters['region'] ?? '') === $r)>{{ $r }}</option>@endforeach</select>
  <select name="career_stage"><option value="">All career stages</option>@foreach(['emerging','mid_career','established','late_career'] as $s)<option value="{{ $s }}" @selected(($filters['career_stage'] ?? '') === $s)>{{ str_replace('_',' ', $s) }}</option>@endforeach</select>
  <select name="medium"><option value="">All media</option>@foreach(['painting','sculpture','photography','installation','video','textile','works_on_paper','print'] as $m)<option value="{{ $m }}" @selected(($filters['medium'] ?? '') === $m)>{{ str_replace('_',' ', $m) }}</option>@endforeach</select>
  <button class="ghost">Apply</button>
</form>
@if($hits->isEmpty())<p class="meta">No artists entered by this path in the selected period.</p>@endif
<div class="grid two">
@foreach($hits as $hit)
  @php($why = $hit['why'])
  <div class="card">
    <a href="{{ route('artists.show', $hit['artist']) }}"><strong>{{ $hit['artist']->display_name }}</strong></a>
    <span class="meta">{{ $hit['artist']->lifeDates() }} · {{ $hit['artist']->based_in }}</span>
    <div class="meta">{{ $paths[$hit['path']] }} on {{ $hit['first_on']->format('j M Y') }} @if(isset($hit['gap_years'])) · after a {{ $hit['gap_years'] }}-year gap @endif</div>
    <h3>Why surfaced</h3>
    <div class="meta">{{ $why['description'] }}</div>
    <div class="meta">{{ $why['documents']->count() }} original item(s) · {{ $why['distinct_writers'] }} writer(s) · {{ $why['distinct_outlets'] }} outlet(s)
      @if($why['syndicated_copies_collapsed']) · {{ $why['syndicated_copies_collapsed'] }} reprint(s) collapsed @endif
      · discussion spans {{ $why['persisted_days'] }} days</div>
    @if($why['campaign_dominant'])<div class="notice">{{ round($why['campaign_share'] * 100) }}% of recent items trace to one campaign{{ $why['campaign_actor'] ? ' ('.$why['campaign_actor']->name.')' : '' }}.</div>@endif
    <ul class="list">@foreach($why['documents']->take(4) as $doc)<li class="meta"><a href="{{ route('documents.show', $doc) }}">{{ $doc->title }}</a> — {{ $doc->source->name }}{{ $doc->writer ? ', '.$doc->writer->name : '' }}</li>@endforeach</ul>
  </div>
@endforeach
</div>
<h2>All artists</h2>
<form class="toolbar" method="get"><input name="q" value="{{ $q }}" placeholder="Name or alias"><button class="ghost">Search</button>
  <a class="btn ghost" href="{{ route('artists.compare') }}">Compare two artists</a></form>
<table><tr><th>Artist</th><th>Based in</th><th>Stage</th><th class="num">Mentions</th><th class="num">Ledger</th><th class="num">Lots</th></tr>
@foreach($all as $a)<tr><td><a href="{{ route('artists.show', $a) }}">{{ $a->display_name }}</a> @if($a->is_collective)<span class="tag">collective</span>@endif</td><td>{{ $a->based_in }}</td><td>{{ str_replace('_',' ', $a->career_stage) }}</td><td class="num">{{ $a->mentions_count }}</td><td class="num">{{ $a->events_count }}</td><td class="num">{{ $a->lots_count }}</td></tr>@endforeach
</table>
@endsection
