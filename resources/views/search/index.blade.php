@extends('layouts.app')
@section('title', 'Search')
@section('content')
<h1>Search</h1>
<form class="toolbar" method="get"><input name="q" value="{{ $q }}" style="min-width:320px" autofocus><button>Search</button></form>
@if($q !== '')
<form method="post" action="{{ route('searches.store') }}" class="toolbar">@csrf<input type="hidden" name="query" value="{{ $q }}"><input name="name" value="{{ $q }}"><button class="ghost">Save this search</button></form>
<div class="grid two">
<section><h2>Artists</h2>@forelse($artists as $a)<div><a href="{{ route('artists.show', $a) }}">{{ $a->display_name }}</a> <span class="meta">{{ $a->based_in }}</span></div>@empty<p class="meta">None.</p>@endforelse</section>
<section><h2>Collectors, dealers &amp; institutions</h2>@forelse($actors as $a)<div><a href="{{ route('collectors.show', $a) }}">{{ $a->name }}</a> <span class="meta">{{ $a->kindLabel() }}</span></div>@empty<p class="meta">None.</p>@endforelse</section>
</div>
<h2>Documents</h2>
<ul class="list">@forelse($documents as $doc)<li>@include('partials.doc-line', ['doc' => $doc])</li>@empty<li class="meta">None.</li>@endforelse</ul>
<h2>Claims</h2>
<ul class="list">@forelse($claims as $c)<li>{{ $c->claim_text }} @if($c->label_term)<span class="tag accent">{{ $c->label_term }}</span>@endif<div class="meta">{{ $c->writer?->name }}, <a href="{{ route('documents.show', $c->document) }}">{{ $c->document->title }}</a>, {{ $c->document->source->name }}</div></li>@empty<li class="meta">None.</li>@endforelse</ul>
@endif
@endsection
