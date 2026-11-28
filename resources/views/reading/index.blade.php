@extends('layouts.app')
@section('title', 'Reading room')
@section('content')
<h1>Reading room</h1>
<p class="lede">Recaps by outlet and issue. Only sources with agreed or pending terms appear here; the full target list is in the <a href="{{ route('sources.index') }}">source directory</a>.</p>
@foreach($sources as $family => $group)
  <h2>{{ \App\Models\Source::FAMILIES[$family] ?? $family }}</h2>
  <div class="grid three">
  @foreach($group as $source)
    <div class="card">
      <a href="{{ route('reading.source', $source) }}"><strong>{{ $source->name }}</strong></a>
      <div class="meta">{{ $source->territory }} · {{ strtoupper($source->language) }} · {{ $source->frequency }} · {{ $source->documents_count }} items</div>
      <div class="meta">Last sync: {{ $source->last_successful_check_at?->diffForHumans() ?? 'never' }} @if($source->isStale())<span class="tag warn">overdue</span>@endif</div>
      <ul class="list">
        @foreach($source->issues as $issue)
          <li><a href="{{ route('reading.issue', [$source, $issue]) }}">{{ $issue->label }}</a>
            <span class="tag {{ in_array($issue->coverage_status, ['missed','limited_access']) ? 'warn' : ($issue->coverage_status === 'complete' ? 'ok' : '') }}">{{ $issue->coverageLabel() }}</span></li>
        @endforeach
      </ul>
    </div>
  @endforeach
  </div>
@endforeach
@endsection
