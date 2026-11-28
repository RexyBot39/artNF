@extends('layouts.app')
@section('title', 'Research notebook')
@section('content')
<h1>Research notebook</h1>
<p class="lede">Your notes are private by default. Group them by investigation and export a dated dossier with bibliography.</p>
<div class="toolbar"><a class="btn" href="{{ route('notebook.export') }}">Export everything (Markdown)</a></div>
<div class="grid two">
<section class="card"><h3>Watchlist</h3>
  @forelse($watch as $w)
    <div>@if($w->watchable instanceof \App\Models\Artist)<a href="{{ route('artists.show', $w->watchable) }}">{{ $w->watchable->display_name }}</a> <span class="tag">artist</span>
    @elseif($w->watchable)<a href="{{ route('collectors.show', $w->watchable) }}">{{ $w->watchable->name }}</a> <span class="tag">{{ $w->watchable->kindLabel() }}</span>@endif</div>
  @empty<p class="meta">Nothing yet. Use “Add to watchlist” on an artist or collector page.</p>@endforelse
</section>
<section class="card"><h3>Saved searches</h3>
  @foreach($searches as $s)<div><a href="{{ route('search', ['q' => $s->query]) }}">{{ $s->name }}</a> <span class="meta">“{{ $s->query }}”</span></div>@endforeach
  <form method="post" action="{{ route('searches.store') }}" class="toolbar">@csrf<input name="name" placeholder="Name" required><input name="query" placeholder="Query" required><button class="ghost">Save</button></form>
</section>
</div>
<h2>Notes</h2>
@include('partials.note-form', ['type' => '', 'id' => ''])
@forelse($investigations as $name => $notes)
  <h3>{{ $name }} <span class="meta">({{ $notes->count() }})</span> @if($name !== 'Unfiled')<a class="meta" href="{{ route('notebook.export', ['investigation' => $name]) }}">export dossier</a>@endif</h3>
  <ul class="list">
  @foreach($notes as $n)
    <li>@if($n->is_disagreement)<span class="tag warn">disagreement</span>@endif {{ $n->body }}
      <div class="meta">{{ $n->created_at->format('j M Y') }}
        @if($n->notable) · on
          @switch(true)
            @case($n->notable instanceof \App\Models\Artist)<a href="{{ route('artists.show', $n->notable) }}">{{ $n->notable->display_name }}</a>@break
            @case($n->notable instanceof \App\Models\Actor)<a href="{{ route('collectors.show', $n->notable) }}">{{ $n->notable->name }}</a>@break
            @case($n->notable instanceof \App\Models\Document)<a href="{{ route('documents.show', $n->notable) }}">{{ $n->notable->title }}</a>@break
            @default {{ class_basename($n->notable) }} #{{ $n->notable_id }}
          @endswitch
        @endif
        <form method="post" action="{{ route('notes.destroy', $n) }}" class="inline">@csrf @method('delete')<button class="ghost" style="padding:0 .4rem;font-size:.8rem">delete</button></form>
      </div></li>
  @endforeach
  </ul>
@empty<p class="meta">No notes yet.</p>@endforelse
@endsection
