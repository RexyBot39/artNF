{{-- One indexed item with its outlet, author, type and flags. --}}
<div>
  <a href="{{ route('documents.show', $doc) }}"><strong>{{ $doc->title }}</strong></a>
  @foreach($doc->flags() as $f)<span class="tag {{ in_array($f, ['Sponsored','Contributor opinion','Retracted']) ? 'warn' : '' }}">{{ $f }}</span>@endforeach
  <div class="meta">
    {{ $doc->source->name }} · {{ $doc->typeLabel() }}
    @if($doc->writer) · <a href="{{ route('writers.show', $doc->writer) }}">{{ $doc->writer->name }}</a>@endif
    · published {{ $doc->published_on?->format('j M Y') ?? 'date unknown' }}
    @if(($showSeen ?? false)) · first seen {{ $doc->first_seen_at->format('j M Y') }}@endif
    @if(($doc->reprints_count ?? 0) > 0) · <span class="tag">{{ $doc->reprints_count }} reprint(s) folded in</span>@endif
  </div>
  @if($doc->central_argument)<div class="meta" style="color:var(--ink)">{{ $doc->central_argument }}</div>@endif
  @if($doc->relationLoaded('artists') && $doc->artists->isNotEmpty())
    <div class="meta">@foreach($doc->artists as $a)<a href="{{ route('artists.show', $a) }}">{{ $a->display_name }}</a> <span class="tag">{{ str_replace('_',' ', $a->pivot->prominence) }}</span>@endforeach</div>
  @endif
</div>
