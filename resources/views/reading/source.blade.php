@extends('layouts.app')
@section('title', $source->name)
@section('content')
<h1>{{ $source->name }}</h1>
<p class="lede">{{ $source->familyLabel() }} · {{ $source->territory }} · {{ strtoupper($source->language) }} · access: {{ str_replace('_',' ', $source->access_depth) }}
 · archive from {{ $source->archive_from?->format('Y') ?? 'unknown' }} · last sync {{ $source->last_successful_check_at?->format('j M Y H:i') ?? 'never' }}</p>
@if(! $source->may_process_text)<div class="notice">Text processing is not licensed for this source. Items show metadata and editor summaries only; no claims are extracted.</div>@endif
<h2>Issues and periods</h2>
<table>
<tr><th>Issue</th><th>Period</th><th>Coverage</th><th class="num">Indexed</th><th class="num">Expected</th></tr>
@foreach($issues as $issue)
<tr><td><a href="{{ route('reading.issue', [$source, $issue]) }}">{{ $issue->label }}</a></td>
<td>{{ $issue->period_start->format('j M Y') }} – {{ $issue->period_end->format('j M Y') }}</td>
<td><span class="tag {{ in_array($issue->coverage_status, ['missed','limited_access']) ? 'warn' : ($issue->coverage_status === 'complete' ? 'ok' : '') }}">{{ $issue->coverageLabel() }}</span></td>
<td class="num">{{ $issue->documents_count }}</td><td class="num">{{ $issue->expected_item_count ?? '—' }}</td></tr>
@endforeach
</table>
@if($unissued->isNotEmpty())
<h2>Continuous items</h2>
<ul class="list">@foreach($unissued as $doc)<li>@include('partials.doc-line', ['doc' => $doc, 'showSeen' => true])</li>@endforeach</ul>
@endif
@endsection
