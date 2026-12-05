@php
    $isEdit = $deposit !== null;
    $tanggal = old('deposit_date', $isEdit ? \Carbon\Carbon::parse($deposit->deposit_date)->format('Y-m-d') : now()->format('Y-m-d'));
@endphp

<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('deposits.update', $deposit) : route('deposits.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="game_id">Game</label>
    <select id="game_id" name="game_id" required>
        <option value="">- Pilih game -</option>
        @foreach ($games as $g)
            <option value="{{ $g->id }}" @selected((string) old('game_id', $deposit?->game_id) === (string) $g->id)>
                {{ $g->name }}{{ $g->is_active ? '' : ' (nonaktif)' }}
            </option>
        @endforeach
    </select>
    @error('game_id') <p class="field-error">{{ $message }}</p> @enderror

    <label for="farmer_id">Farmer</label>
    <select id="farmer_id" name="farmer_id" required>
        <option value="">- Pilih farmer -</option>
        @foreach ($farmers as $f)
            <option value="{{ $f->id }}" @selected((string) old('farmer_id', $deposit?->farmer_id) === (string) $f->id)>
                {{ $f->name }}{{ $f->is_active ? '' : ' (nonaktif)' }}
            </option>
        @endforeach
    </select>
    @error('farmer_id') <p class="field-error">{{ $message }}</p> @enderror

    <label for="character_id">Karakter penyetor (opsional)</label>
    <select id="character_id" name="character_id">
        <option value="">- Tanpa karakter -</option>
        @foreach ($characters as $c)
            <option value="{{ $c->id }}" data-game="{{ $c->game_id }}"
                @selected((string) old('character_id', $deposit?->character_id) === (string) $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
    @error('character_id') <p class="field-error">{{ $message }}</p> @enderror

    <label for="gold_amount">Jumlah gold</label>
    <input id="gold_amount" name="gold_amount" type="number" min="1" step="1"
           value="{{ old('gold_amount', $deposit?->gold_amount) }}" placeholder="mis. 300000" required>
    <p class="hint" id="hint-gold"></p>
    @error('gold_amount') <p class="field-error">{{ $message }}</p> @enderror

    <label for="deposit_date">Tanggal setoran</label>
    <input id="deposit_date" name="deposit_date" type="date" value="{{ $tanggal }}" max="{{ now()->format('Y-m-d') }}" required>
    @error('deposit_date') <p class="field-error">{{ $message }}</p> @enderror

    <label for="proof">Bukti Money Log{{ $isEdit ? ' (kosongkan jika tidak diganti)' : '' }}</label>
    <input id="proof" name="proof" type="file" accept="image/png,image/jpeg,image/webp" {{ $isEdit ? '' : 'required' }}>
    @error('proof') <p class="field-error">{{ $message }}</p> @enderror

    @if ($isEdit && $deposit->proof_path)
        <img src="{{ route('deposits.proof', $deposit) }}" alt="Bukti saat ini" class="thumb-lg">
    @endif
    <img id="pratinjau" alt="Pratinjau bukti" class="thumb-lg" hidden>

    <label for="notes">Catatan (opsional)</label>
    <textarea id="notes" name="notes" rows="3"
              placeholder="mis. setoran sesi pagi dan malam">{{ old('notes', $deposit?->notes) }}</textarea>
    @error('notes') <p class="field-error">{{ $message }}</p> @enderror

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">{{ $isEdit ? 'Simpan' : 'Catat Setoran' }}</button>
        <a href="{{ route('deposits.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>

<script>
    const gameEl = document.getElementById('game_id');
    const karakterEl = document.getElementById('character_id');
    const goldEl = document.getElementById('gold_amount');
    const hintEl = document.getElementById('hint-gold');
    const buktiEl = document.getElementById('proof');
    const pratinjauEl = document.getElementById('pratinjau');

    function aturKarakter() {
        const gameId = gameEl.value;
        let pilihanMasihValid = false;

        Array.from(karakterEl.options).forEach((opsi) => {
            if (!opsi.value) return;
            const cocok = opsi.dataset.game === gameId;
            opsi.hidden = !cocok;
            opsi.disabled = !cocok;
            if (cocok && opsi.selected) pilihanMasihValid = true;
        });

        if (!pilihanMasihValid) karakterEl.value = '';
    }

    function aturHint() {
        const nilai = parseInt(goldEl.value) || 0;
        hintEl.textContent = nilai > 0 ? '= ' + nilai.toLocaleString('id-ID') + ' gold' : '';
    }

    gameEl.addEventListener('change', aturKarakter);
    goldEl.addEventListener('input', aturHint);

    buktiEl.addEventListener('change', () => {
        const berkas = buktiEl.files[0];
        if (berkas) {
            pratinjauEl.src = URL.createObjectURL(berkas);
            pratinjauEl.hidden = false;
        } else {
            pratinjauEl.hidden = true;
        }
    });

    aturKarakter();
    aturHint();
</script>