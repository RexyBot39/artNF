@extends('layouts.app')
@section('title', 'Source directory')
@section('content')
<h1>Source directory</h1>
<p class="lede">Every source the observatory monitors or intends to. A subscription, feed or public page is not a licence: each permitted use is recorded separately, and anything not recorded is treated as not permitted.</p>
<p>@foreach($byStatus as $s => $n)<span class="tag {{ $s === 'licensed' ? 'ok' : ($s === 'target' ? '' : 'warn') }}">{{ $s }} · {{ $n }}</span>@endforeach</p>
@foreach($sources as $family => $group)
<h2>{{ \App\Models\Source::FAMILIES[$family] ?? $family }}</h2>
<table>
<tr><th>Source</th><th>Territory · lang</th><th>Frequency</th><th>Terms</th><th>Access</th><th>Permitted uses</th><th>Ingest</th><th>Last sync</th><th class="num">Items</th></tr>
@foreach($group as $s)
<tr>
  <td>@if($s->documents_count)<a href="{{ route('reading.source', $s) }}">{{ $s->name }}</a>@else{{ $s->name }}@endif @if($s->nominated_by)<div class="meta">nominated by {{ $s->nominated_by }}</div>@endif</td>
  <td>{{ $s->territory }} · {{ strtoupper($s->language) }}</td>
  <td>{{ $s->frequency }}</td>
  <td><span class="tag {{ $s->rights_status === 'licensed' ? 'ok' : ($s->rights_status === 'target' ? '' : 'warn') }}">{{ $s->rights_status }}</span></td>
  <td>{{ str_replace('_',' ', $s->access_depth) }}@if($s->archive_from)<div class="meta">from {{ $s->archive_from->format('Y') }}</div>@endif</td>
  <td class="meta">@foreach(['may_process_text' => 'text processing', 'may_archive' => 'archiving', 'may_display_excerpt' => 'excerpts', 'may_use_images' => 'images', 'may_republish' => 'republication'] as $f => $l)@if($s->$f)<span class="tag ok">{{ $l }}</span>@endif @endforeach
    @if(! $s->may_process_text && ! $s->may_archive && ! $s->may_display_excerpt)<span class="tag">none recorded</span>@endif
    @if($s->rights_notes)<div>{{ $s->rights_notes }}</div>@endif</td>
  <td class="meta">{{ str_replace('_',' ', $s->ingest_method) }}@if($s->check_interval_minutes)<br>every {{ $s->check_interval_minutes }} min @endif @if($s->expected_lag_hours)<br>lag ~{{ $s->expected_lag_hours }}h @endif</td>
  <td class="meta">{{ $s->last_successful_check_at?->diffForHumans() ?? 'never' }} @if($s->isStale())<span class="tag warn">overdue</span>@endif</td>
  <td class="num">{{ $s->documents_count }}</td>
</tr>
@endforeach
</table>
@endforeach
<h2>Nominate an overlooked publication</h2>
<form method="post" action="{{ route('sources.nominate') }}" class="card">
  @csrf
  <div class="toolbar">
    <input name="name" placeholder="Publication name" required>
    <select name="family">@foreach(\App\Models\Source::FAMILIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    <input name="territory" placeholder="Territory"><input name="language" placeholder="Language code" size="6"><input name="homepage_url" type="url" placeholder="https://…">
  </div>
  <textarea name="notes" placeholder="Why it matters — what does it cover that the current network misses?"></textarea>
  <button>Nominate</button>
</form>
@endsection
