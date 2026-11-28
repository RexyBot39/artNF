<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · artNF</title><link rel="stylesheet" href="{{ asset('css/app.css') }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" href="{{ asset('img/favicon-32.png') }}" media="(prefers-color-scheme: light)">
<link rel="icon" type="image/png" href="{{ asset('img/favicon-32-dark.png') }}" media="(prefers-color-scheme: dark)">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
</head>
<body><main style="max-width:420px;margin:12vh auto">
<h1 class="login-logo"><picture>
  <source srcset="{{ asset('img/artnf-logo-dark.png') }}" media="(prefers-color-scheme: dark)">
  <img src="{{ asset('img/artnf-logo.png') }}" alt="artNF" width="640" height="174">
</picture></h1>
<p class="lede">Contemporary Art Observatory · private research workspace.</p>
@if($errors->any())<div class="flash error">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ url('/login') }}" class="card">
  @csrf
  <p><label class="meta">Email</label><br><input name="email" type="email" value="{{ old('email') }}" required style="width:100%"></p>
  <p><label class="meta">Password</label><br><input name="password" type="password" required style="width:100%"></p>
  <button>Sign in</button>
</form>
</main></body></html>
