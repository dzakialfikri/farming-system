@php
    $isEdit = $material !== null;
    $aktif = old() ? (bool) old('is_active') : ($isEdit ? $material->is_active : true);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('materials.update', $material) : route('materials.store') }}"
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
                @selected((string) old('game_id', $material?->game_id) === (string) $g->id)>
                {{ $g->name }}{{ $g->is_active ? '' : ' (nonaktif)' }}
            </option>
        @endforeach
    </select>
    @error('game_id') <p class="field-error">{{ $message }}</p> @enderror

    <label for="name">Nama material</label>
    <input id="name" name="name" type="text" value="{{ old('name', $material?->name) }}" required>
    @error('name') <p class="field-error">{{ $message }}</p> @enderror

    <label for="unit">Satuan</label>
    <input id="unit" name="unit" type="text" list="daftar-satuan"
           value="{{ old('unit', $material?->unit) }}" placeholder="mis. gold, buah, stack" required>
    <datalist id="daftar-satuan">
        <option value="gold">
        <option value="buah">
        <option value="stack">
        <option value="unit">
    </datalist>
    @error('unit') <p class="field-error">{{ $message }}</p> @enderror

    <label class="check">
        <input type="checkbox" name="is_active" value="1" @checked($aktif)> Material aktif
    </label>

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">Simpan</button>
        <a href="{{ route('materials.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>