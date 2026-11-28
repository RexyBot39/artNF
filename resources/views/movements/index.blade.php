@extends('layouts.app')
@section('title', 'Critic & movement atlas')
@section('content')
<h1>Critic &amp; movement atlas</h1>
<p class="lede">Dossiers distinguish four kinds of label: algorithmic themes, names proposed by critics, artists’ self-descriptions and historically established movements. A candidate is flagged when at least three independent critics across two outlets use a related label; artist and curator statements are counted as separate voices.</p>
<h2>Dossiers</h2>
<table><tr><th>Name</th><th>Kind of label</th><th>Status</th><th class="num">Claims</th><th class="num">Artists</th></tr>
@foreach($movements as $m)<tr><td><a href="{{ route('movements.show', $m) }}">{{ $m->name }}</a></td><td>{{ $m->labelKindLabel() }}</td>
<td><span class="tag {{ $m->status === 'published' ? 'ok' : 'warn' }}">{{ str_replace('_',' ', $m->status) }}</span>@if($m->editor_nominated)<span class="tag">editor nominated</span>@endif</td>
<td class="num">{{ $m->claims_count }}</td><td class="num">{{ $m->artists_count }}</td></tr>@endforeach
</table>
<h2>Labels in critics’ writing</h2>
<div class="toolbar"><div class="seg">@foreach([90 => '90 days', 180 => '180 days', 365 => '1 year'] as $w => $l)<a class="{{ $window === $w ? 'on' : '' }}" href="{{ route('movements.index', ['window' => $w]) }}">{{ $l }}</a>@endforeach</div></div>
<table><tr><th>Label</th><th class="num">Independent critics</th><th class="num">Outlets</th><th class="num">Earlier uses</th><th>Other voices</th><th>Stances</th><th>Oldest in archive</th><th></th></tr>
@foreach($candidates as $c)
<tr>
  <td><strong>{{ $c['terms']->implode(' / ') }}</strong> @if($c['meets_threshold'])<span class="tag accent">meets threshold</span>@endif
    <div class="meta">@foreach($c['artists']->take(5) as $a)<a href="{{ route('artists.show', $a) }}">{{ $a->display_name }}</a>@if(! $loop->last), @endif @endforeach</div></td>
  <td class="num">{{ $c['independent_writers'] }}</td><td class="num">{{ $c['outlets'] }}</td><td class="num">{{ $c['baseline_claims'] }}</td>
  <td>@foreach($c['other_voices'] as $r => $n)<span class="tag">{{ $r }} · {{ $n }}</span>@endforeach</td>
  <td>@foreach($c['stances'] as $s => $n)<span class="tag">{{ $s }} · {{ $n }}</span>@endforeach</td>
  <td class="meta">@if($c['oldest_in_archive'])<a href="{{ route('documents.show', $c['oldest_in_archive']) }}">{{ $c['oldest_in_archive']->published_on?->format('Y') }}, {{ $c['oldest_in_archive']->source->name }}</a><br>oldest found in the archive, not a claim of origin @endif</td>
  <td>@if($c['existing_movement'])<a href="{{ route('movements.show', $c['existing_movement']) }}">Dossier</a>@elseif(auth()->user()->isEditor())
    <form method="post" action="{{ route('movements.open') }}">@csrf<input type="hidden" name="key" value="{{ $c['key'] }}"><button class="ghost">{{ $c['meets_threshold'] ? 'Open for review' : 'Nominate' }}</button></form>@endif</td>
</tr>
@endforeach
</table>
@endsection
