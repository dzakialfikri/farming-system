@php
    $isEdit = $task !== null;
    $aktif = old() ? (bool) old('is_active') : ($isEdit ? $task->is_active : true);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('tasks.update', $task) : route('tasks.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="title">Nama tugas</label>
    <input id="title" name="title" type="text" value="{{ old('title', $task?->title) }}"
           placeholder="mis. Farming gold minggu ini" required>
    @error('title') <p class="field-error">{{ $message }}</p> @enderror

    <label for="game_id">Game</label>
    <select id="game_id" name="game_id" required>
        <option value="">- Pilih game -</option>
        @foreach ($games as $g)
            <option value="{{ $g->id }}"
                @selected((string) old('game_id', $task?->game_id) === (string) $g->id)>
                {{ $g->name }}{{ $g->is_active ? '' : ' (nonaktif)' }}
            </option>
        @endforeach
    </select>
    @error('game_id') <p class="field-error">{{ $message }}</p> @enderror

    <label for="material_id">Material</label>
    <select id="material_id" name="material_id" required>
        <option value="">- Pilih material -</option>
        @foreach ($materials as $m)
            <option value="{{ $m->id }}" data-game="{{ $m->game_id }}" data-unit="{{ $m->unit }}"
                @selected((string) old('material_id', $task?->material_id) === (string) $m->id)>
                {{ $m->name }}{{ $m->is_active ? '' : ' (nonaktif)' }}
            </option>
        @endforeach
    </select>
    @error('material_id') <p class="field-error">{{ $message }}</p> @enderror

    <label for="target_amount">Target jumlah</label>
    <div class="input-group">
        <input id="target_amount" name="target_amount" type="number" min="1" step="1"
               value="{{ old('target_amount', $task?->target_amount) }}" required>
        <span class="unit-label" id="unit-label"></span>
    </div>
    @error('target_amount') <p class="field-error">{{ $message }}</p> @enderror

    <div class="form-row">
        <div>
            <label for="start_date">Tanggal mulai (opsional)</label>
            <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $task?->start_date) }}">
            @error('start_date') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="due_date">Tenggat (opsional)</label>
            <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $task?->due_date) }}">
            @error('due_date') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <label for="description">Deskripsi (opsional)</label>
    <textarea id="description" name="description" rows="3">{{ old('description', $task?->description) }}</textarea>
    @error('description') <p class="field-error">{{ $message }}</p> @enderror

    <label class="check">
        <input type="checkbox" name="is_active" value="1" @checked($aktif)> Tugas aktif
    </label>

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">Simpan</button>
        <a href="{{ route('tasks.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>

<script>
    const gameSelect = document.getElementById('game_id');
    const materialSelect = document.getElementById('material_id');
    const unitLabel = document.getElementById('unit-label');

    function aturSatuan() {
        const opsi = materialSelect.selectedOptions[0];
        unitLabel.textContent = opsi && opsi.dataset.unit ? opsi.dataset.unit : '';
    }

    function aturMaterial() {
        const gameId = gameSelect.value;
        let pilihanMasihValid = false;

        Array.from(materialSelect.options).forEach((opsi) => {
            if (!opsi.value) return;
            const cocok = opsi.dataset.game === gameId;
            opsi.hidden = !cocok;
            opsi.disabled = !cocok;
            if (cocok && opsi.selected) pilihanMasihValid = true;
        });

        if (!pilihanMasihValid) materialSelect.value = '';
        aturSatuan();
    }

    gameSelect.addEventListener('change', aturMaterial);
    materialSelect.addEventListener('change', aturSatuan);
    aturMaterial();
</script>