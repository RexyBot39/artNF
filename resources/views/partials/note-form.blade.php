<form method="post" action="{{ route('notes.store') }}" class="card" style="margin-top:1rem">
  @csrf
  <input type="hidden" name="notable_type" value="{{ $type }}"><input type="hidden" name="notable_id" value="{{ $id }}">
  <label class="meta">Private annotation</label>
  <textarea name="body" required placeholder="What do you make of this?"></textarea>
  <div class="toolbar">
    <input name="investigation" placeholder="Investigation (optional)">
    <label class="meta"><input type="checkbox" name="is_disagreement" value="1"> Mark as disagreement</label>
    <button>Save note</button>
  </div>
</form>
