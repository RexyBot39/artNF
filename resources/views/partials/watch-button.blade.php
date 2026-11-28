<form method="post" action="{{ route('watch.toggle') }}" class="inline">
  @csrf<input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $id }}">
  <button class="{{ $watching ? 'ghost' : '' }}">{{ $watching ? 'Watching ✓' : 'Add to watchlist' }}</button>
</form>
