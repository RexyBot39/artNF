<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · Contemporary Art Observatory</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><main style="max-width:420px;margin:12vh auto">
<h1>Contemporary Art Observatory</h1>
<p class="lede">Private research workspace.</p>
@if($errors->any())<div class="flash error">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ url('/login') }}" class="card">
  @csrf
  <p><label class="meta">Email</label><br><input name="email" type="email" value="{{ old('email') }}" required style="width:100%"></p>
  <p><label class="meta">Password</label><br><input name="password" type="password" required style="width:100%"></p>
  <button>Sign in</button>
</form>
</main></body></html>
