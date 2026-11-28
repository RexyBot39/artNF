<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Observatory') · artNF</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" href="{{ asset('img/favicon-32.png') }}" media="(prefers-color-scheme: light)">
<link rel="icon" type="image/png" href="{{ asset('img/favicon-32-dark.png') }}" media="(prefers-color-scheme: dark)">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
</head>
<body>
<div class="shell">
  <nav class="side">
    <a class="brand" href="{{ route('today') }}" aria-label="artNF — home">
    <picture>
      <source srcset="{{ asset('img/artnf-logo-dark.png') }}" media="(prefers-color-scheme: dark)">
      <img src="{{ asset('img/artnf-logo.png') }}" alt="artNF" width="640" height="174">
    </picture>
      <span class="brand-sub">Contemporary Art Observatory</span>
    </a>
    @php($r = request()->route()?->getName() ?? '')
    <div class="group">Daily</div>
    <a class="item {{ $r === 'today' ? 'active' : '' }}" href="{{ route('today') }}">Today</a>
    <a class="item {{ str_starts_with($r, 'reading') ? 'active' : '' }}" href="{{ route('reading.index') }}">Reading room</a>
    <a class="item {{ str_starts_with($r, 'coverage') ? 'active' : '' }}" href="{{ route('coverage') }}">Editorial coverage</a>
    <div class="group">Research</div>
    <a class="item {{ str_starts_with($r, 'artists') ? 'active' : '' }}" href="{{ route('artists.index') }}">Artists</a>
    <a class="item {{ str_starts_with($r, 'movements') || str_starts_with($r, 'writers') ? 'active' : '' }}" href="{{ route('movements.index') }}">Critic &amp; movement atlas</a>
    <a class="item {{ str_starts_with($r, 'collectors') ? 'active' : '' }}" href="{{ route('collectors.index') }}">Collectors &amp; dealers</a>
    <a class="item {{ str_starts_with($r, 'market') ? 'active' : '' }}" href="{{ route('market') }}">Market comparison</a>
    <a class="item {{ str_starts_with($r, 'notebook') ? 'active' : '' }}" href="{{ route('notebook') }}">Research notebook</a>
    <div class="group">Operations</div>
    <a class="item {{ str_starts_with($r, 'sources') ? 'active' : '' }}" href="{{ route('sources.index') }}">Source directory</a>
    @if(auth()->user()?->isEditor())
      <a class="item {{ str_starts_with($r, 'review') ? 'active' : '' }}" href="{{ route('review.index') }}">Review queue</a>
    @endif
    <form method="get" action="{{ route('search') }}" style="margin-top:1rem"><input name="q" placeholder="Search…" value="{{ request('q') }}" style="width:100%"></form>
    @auth
      <form method="post" action="{{ route('logout') }}" style="margin-top:1rem">@csrf<span class="meta">{{ auth()->user()->name }} · {{ auth()->user()->role }}</span><br><button class="ghost" style="margin-top:.3rem">Sign out</button></form>
    @endauth
  </nav>
  <main>
    @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="flash error">{{ $errors->first() }}</div>@endif
    @yield('content')
  </main>
</div>
</body>
</html>
