@php
    $isEdit = $game !== null;
    $aktif = old() ? (bool) old('is_active') : ($isEdit ? $game->is_active : true);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('games.update', $game) : route('games.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="name">Nama game</label>
    <input id="name" name="name" type="text" value="{{ old('name', $game?->name) }}" required>
    @error('name') <p class="field-error">{{ $message }}</p> @enderror

    <label for="description">Deskripsi (opsional)</label>
    <textarea id="description" name="description" rows="3">{{ old('description', $game?->description) }}</textarea>
    @error('description') <p class="field-error">{{ $message }}</p> @enderror

    <label class="check">
        <input type="checkbox" name="is_active" value="1" @checked($aktif)> Game aktif
    </label>

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">Simpan</button>
        <a href="{{ route('games.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>