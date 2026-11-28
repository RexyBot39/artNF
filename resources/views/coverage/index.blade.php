@extends('layouts.app')
@section('title', 'Editorial coverage')
@section('content')
<h1>Editorial coverage</h1>
<p class="lede">Who received a cover, a substantial review, an interview or a passing mention. Rates are per 100 original items each outlet published in the window; raw counts are always shown. Syndicated copies are excluded.</p>
<form class="toolbar" method="get">
  <div class="seg">@foreach([30, 90, 365] as $w)<a class="{{ $window === $w ? 'on' : '' }}" href="{{ route('coverage', ['window' => $w, 'artists' => request('artists')]) }}">{{ $w === 365 ? '1 year' : $w.' days' }}</a>@endforeach</div>
  <input type="hidden" name="window" value="{{ $window }}">
  <select name="artists[]" multiple size="1" style="min-width:240px">
    @foreach($allArtists as $a)<option value="{{ $a->id }}" @selected(in_array($a->id, $artistIds))>{{ $a->display_name }}</option>@endforeach
  </select>
  <button class="ghost">Compare selected</button>
</form>
<h2>Artists</h2>
<table>
<tr><th>Artist</th><th class="num">Items</th><th class="num">Cover</th><th class="num">Substantial</th><th class="num">Interview</th><th class="num">Passing</th><th class="num">Sponsored</th><th>By outlet (count · per 100 items)</th></tr>
@foreach($rows as $row)
@php($p = $row['by_prominence'])
<tr>
  <td><a href="{{ route('artists.show', $row['artist_id']) }}">{{ $artists[$row['artist_id']]->display_name ?? '#'.$row['artist_id'] }}</a></td>
  <td class="num">{{ $row['total'] }}</td><td class="num">{{ $p['cover'] ?? 0 }}</td><td class="num">{{ $p['substantial'] ?? 0 }}</td>
  <td class="num">{{ $p['interview_subject'] ?? 0 }}</td><td class="num">{{ $p['passing'] ?? 0 }}</td><td class="num">{{ $row['sponsored'] }}</td>
  <td class="meta">@foreach($row['by_outlet'] as $o){{ $sources[$o['source_id']]->name }}: {{ $o['count'] }} of {{ $o['outlet_output'] }} · {{ $o['per_100_items'] ?? '—' }}<br>@endforeach</td>
</tr>
@endforeach
</table>
<h2>Critics</h2>
<table>
<tr><th>Writer</th><th class="num">Original items</th><th class="num">Outlets</th><th>Types</th></tr>
@foreach($writerRows as $w)
<tr><td><a href="{{ route('writers.show', $w['writer_id']) }}">{{ $writers[$w['writer_id']]->name }}</a></td><td class="num">{{ $w['total'] }}</td><td class="num">{{ $w['outlets'] }}</td>
<td>@foreach($w['by_type'] as $t => $n)<span class="tag">{{ $t }} · {{ $n }}</span>@endforeach</td></tr>
@endforeach
</table>
<h2>Outlet output in window</h2>
<table><tr><th>Outlet</th><th class="num">Original items</th></tr>
@foreach($output as $sid => $n)<tr><td>{{ $sources[$sid]->name }}</td><td class="num">{{ $n }}</td></tr>@endforeach
</table>
<h2>Coverage by region and language</h2>
<table><tr><th>Territory · language</th><th class="num">Sources</th><th class="num">Licensed</th><th class="num">Items in window</th></tr>
@foreach($regional as $r)<tr><td>{{ $r['group'] }}</td><td class="num">{{ $r['sources'] }}</td><td class="num">{{ $r['licensed'] }}</td><td class="num">{{ $r['items'] }}</td></tr>@endforeach
</table>
@endsection
