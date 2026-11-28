@extends('layouts.app')
@section('title', 'Collectors & dealers')
@section('content')
<h1>Collectors &amp; dealers</h1>
<p class="lede">People, galleries, family collections and foundations. An individual, their foundation, a dealer’s personal collection and the gallery business are separate records. Each followed actor records why it is followed.</p>
<form class="toolbar" method="get">
  <input name="q" value="{{ request('q') }}" placeholder="Name">
  <select name="kind"><option value="">All kinds</option>@foreach(\App\Models\Actor::KINDS as $k => $l)<option value="{{ $k }}" @selected($kind === $k)>{{ $l }}</option>@endforeach</select>
  <label class="meta"><input type="checkbox" name="cohort" value="1" @checked(request('cohort'))> Followed cohort only</label>
  <button class="ghost">Filter</button>
</form>
<table><tr><th>Name</th><th>Kind</th><th>Based in</th><th>Why followed</th><th class="num">Published entries</th></tr>
@foreach($actors as $a)<tr><td><a href="{{ route('collectors.show', $a) }}">{{ $a->name }}</a> @if($a->in_cohort)<span class="tag accent">cohort</span>@endif</td><td>{{ $a->kindLabel() }}</td><td>{{ $a->based_in }}</td>
<td class="meta">{{ $a->followed_because }}{{ $a->cohort_source ? ' · '.$a->cohort_source : '' }}</td><td class="num">{{ $a->published_events_count }}</td></tr>@endforeach
</table>
@endsection
