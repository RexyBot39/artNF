{{-- A ledger event with participants and every supporting source. --}}
<div>
  <span class="tag accent">{{ $event->event_type->label() }}</span>
  @if($event->review_status->value !== 'accepted')<span class="tag warn">{{ ucfirst($event->review_status->value) }}</span>@endif
  @if($event->contradiction_group)<span class="tag warn">Conflicting accounts</span>@endif
  @if($event->artist)<a href="{{ route('artists.show', $event->artist) }}">{{ $event->artist->display_name }}</a>@endif
  @if($event->work) — <em>{{ $event->work->title }}</em>@elseif($event->identification_level === 'artist_known_work_unspecified') — <span class="meta">work unspecified</span>@endif
  <div class="meta">
    {{ $event->dateText() }}
    @if($event->announced_on) · announced {{ $event->announced_on->format('j M Y') }}@endif
    · first seen {{ $event->first_seen_at->format('j M Y') }}
    @if($event->venue) · {{ $event->venue }}@endif
    · {{ $event->priceText() }}
  </div>
  <div class="meta">
    @foreach($event->participants as $p)
      {{ ucfirst(str_replace('_',' ', $p->role)) }}:
      @if($p->actor)<a href="{{ route('collectors.show', $p->actor) }}">{{ $p->actor->name }}</a>@else{{ $p->displayName() }}@endif
      @if(! $loop->last) · @endif
    @endforeach
  </div>
  @if($event->preserved_wording)<div class="meta">Credit line: <q>{{ $event->preserved_wording }}</q></div>@endif
  @foreach($event->evidence as $ev)
    <div class="evidence">
      <span class="tag {{ $ev->relation === 'contradicts' ? 'warn' : '' }}">{{ $ev->relation }}</span>
      <span class="tag">{{ str_replace('_',' ', $ev->evidence_kind) }}</span>
      @if($ev->is_independent_confirmation)<span class="tag ok">independent confirmation</span>@endif
      <a href="{{ route('documents.show', $ev->document) }}">{{ $ev->document->title }}</a>, {{ $ev->document->source->name }}
      @if($ev->excerpt && $ev->document->source->may_display_excerpt)<blockquote>{{ $ev->excerpt }}</blockquote>@endif
    </div>
  @endforeach
</div>
