@php
    $isEdit = $character !== null;
    $aktif = old() ? (bool) old('is_active') : ($isEdit ? $character->is_active : true);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('characters.update', $character) : route('characters.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="game_id">Game</label>
    <select id="game_id" name="game_id" required>
        <option value="">- Pilih game -</option>
        @foreach ($games as $g)
            <option value="{{ $g->id }}"
                @selected((string) old('game_id', $character?->game_id) === (string) $g->id)>
                {{ $g->name }}{{ $g->is_active ? '' : ' (nonaktif)' }}
            </option>
        @endforeach
    </select>
    @error('game_id') <p class="field-error">{{ $message }}</p> @enderror

    <label for="name">Nama karakter</label>
    <input id="name" name="name" type="text" value="{{ old('name', $character?->name) }}" required>
    @error('name') <p class="field-error">{{ $message }}</p> @enderror

    <label for="notes">Catatan (opsional)</label>
    <textarea id="notes" name="notes" rows="3">{{ old('notes', $character?->notes) }}</textarea>
    @error('notes') <p class="field-error">{{ $message }}</p> @enderror

    <label class="check">
        <input type="checkbox" name="is_active" value="1" @checked($aktif)> Karakter aktif
    </label>

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">Simpan</button>
        <a href="{{ route('characters.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>