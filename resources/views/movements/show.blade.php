@extends('layouts.app')
@section('title', $movement->name)
@section('content')
<p class="meta"><a href="{{ route('movements.index') }}">Atlas</a></p>
<h1>{{ $movement->name }}</h1>
<p class="lede"><span class="tag accent">{{ $movement->labelKindLabel() }}</span> <span class="tag {{ $movement->status === 'published' ? 'ok' : 'warn' }}">{{ str_replace('_',' ', $movement->status) }}</span>
 Terms: {{ $movement->terms->pluck('term')->implode(', ') }} @if($movement->reviewed_at) · reviewed {{ $movement->reviewed_at->format('j M Y') }}@endif</p>
@if($movement->status !== 'published')<div class="notice">This is a working dossier, not a settled movement. Treat the grouping as a hypothesis until a historian has reviewed it.</div>@endif
<div class="grid two">
  <div class="card"><h3>Working definition</h3><p>{{ $movement->working_definition ?: 'Not yet written.' }}</p></div>
  <div class="card"><h3>Counterarguments</h3><p>{{ $movement->counterarguments ?: 'Not yet written.' }}</p>
    <p class="meta">{{ $counter->count() }} claim(s) dispute or reject the label.</p></div>
</div>
@if($movement->geographic_context)<h2>Geographic context</h2><p>{{ $movement->geographic_context }}</p>@endif
@if($places->isNotEmpty())<p class="meta">Places cited: @foreach($places as $p => $n)<span class="tag">{{ $p }} · {{ $n }}</span>@endforeach</p>@endif
@if($comparisons->isNotEmpty())<p class="meta">Historical comparisons: @foreach($comparisons as $p => $n)<span class="tag">{{ $p }} · {{ $n }}</span>@endforeach</p>@endif
<h2>Artists</h2>
@foreach($movement->artists as $a)<a href="{{ route('artists.show', $a) }}">{{ $a->display_name }}</a> <span class="meta">({{ $a->based_in }})</span> @if($a->pivot->artist_rejects_grouping)<span class="tag warn">rejects the grouping</span>@endif @if(! $loop->last)· @endif @endforeach
<h2>Timeline of uses</h2>
<div class="timeline">
@foreach($claims as $c)
  <div style="margin-bottom:.6rem"><span class="when">{{ $c->document->published_on?->format('Y-m-d') }}</span>
    <span class="tag">{{ $c->speaker_role }}</span> <span class="tag {{ $c->pivot->is_counterexample ? 'warn' : '' }}">{{ $c->stance }}</span> <span class="tag accent">{{ $c->label_term }}</span>
    {{ $c->claim_text }}
    <div class="meta">{{ $c->writer?->name }}, <a href="{{ route('documents.show', $c->document) }}">{{ $c->document->title }}</a>, {{ $c->document->source->name }} @if($c->original_language !== 'en') · original in {{ $c->original_language }}@endif</div>
    @if($c->original_text)<blockquote lang="{{ $c->original_language }}">{{ $c->original_text }}</blockquote>@endif
  </div>
@endforeach
</div>
@can('edit')
<h2>Editorial review</h2>
<form method="post" action="{{ route('movements.update', $movement) }}" class="card">
  @csrf @method('put')
  <div class="toolbar">
    <select name="status">@foreach(['candidate','in_review','published','rejected'] as $s)<option value="{{ $s }}" @selected($movement->status === $s)>{{ str_replace('_',' ', $s) }}</option>@endforeach</select>
    <select name="label_kind">@foreach(\App\Models\Movement::LABEL_KINDS as $k => $l)<option value="{{ $k }}" @selected($movement->label_kind === $k)>{{ $l }}</option>@endforeach</select>
  </div>
  <label class="meta">Working definition</label><textarea name="working_definition">{{ $movement->working_definition }}</textarea>
  <label class="meta">Counterarguments</label><textarea name="counterarguments">{{ $movement->counterarguments }}</textarea>
  <label class="meta">Geographic context</label><textarea name="geographic_context">{{ $movement->geographic_context }}</textarea>
  <button>Save dossier</button>
</form>
@endcan
@endsection
