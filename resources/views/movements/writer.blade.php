@extends('layouts.app')
@section('title', $writer->name)
@section('content')
<p class="meta"><a href="{{ route('movements.index') }}">Atlas</a></p>
<h1>{{ $writer->name }}</h1>
<p class="lede">{{ ucfirst($writer->primary_role) }} · {{ $writer->based_in }} · {{ $documents->count() }} original item(s) in the archive</p>
<h2>Vocabulary through time</h2>
@forelse($vocabulary as $year => $terms)<div><span class="when meta">{{ $year }}</span> @foreach($terms as $t)<span class="tag {{ in_array($t['stance'], ['disputes','rejects']) ? 'warn' : 'accent' }}">{{ $t['term'] }} · {{ $t['stance'] }}</span>@endforeach</div>@empty<p class="meta">No labelled claims yet.</p>@endforelse
<h2>Arguments</h2>
<ul class="list">@foreach($claims as $c)<li>{{ $c->claim_text }} <div class="meta"><a href="{{ route('documents.show', $c->document) }}">{{ $c->document->title }}</a>, {{ $c->document->source->name }}, {{ $c->document->published_on?->format('M Y') }} @foreach($c->artists as $a) · <a href="{{ route('artists.show', $a) }}">{{ $a->display_name }}</a>@endforeach</div></li>@endforeach</ul>
<h2>Writing</h2>
<ul class="list">@foreach($documents as $doc)<li>@include('partials.doc-line', ['doc' => $doc])</li>@endforeach</ul>
@endsection
