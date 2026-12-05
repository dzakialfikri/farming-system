@extends('layouts.app')

@section('title', 'Rate Baru')

@section('content')
    <h1 class="greeting">Rate Gold Baru</h1>
    <p class="muted">Rate lama tetap tersimpan sebagai riwayat. Rate baru berlaku mulai tanggal yang dipilih.</p>

    <form method="POST" action="{{ route('rates.store') }}" class="form-card">
        @csrf

        <label for="game_id">Game</label>
        <select id="game_id" name="game_id" required>
            <option value="">- Pilih game -</option>
            @foreach ($games as $g)
                <option value="{{ $g->id }}" @selected((string) old('game_id') === (string) $g->id)>{{ $g->name }}</option>
            @endforeach
        </select>
        @error('game_id') <p class="field-error">{{ $message }}</p> @enderror

        <div class="form-row">
            <div>
                <label for="unit_gold">Per berapa gold</label>
                <input id="unit_gold" name="unit_gold" type="number" min="1" step="1" value="{{ old('unit_gold', 1000) }}" required>
                @error('unit_gold') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="price">Harga (Rp)</label>
                <input id="price" name="price" type="number" min="1" step="1" value="{{ old('price') }}" placeholder="mis. 50000" required>
                @error('price') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="hint" id="hint-rate"></p>

        <label for="effective_date">Berlaku mulai</label>
        <input id="effective_date" name="effective_date" type="date" value="{{ old('effective_date', now()->format('Y-m-d')) }}" required>
        @error('effective_date') <p class="field-error">{{ $message }}</p> @enderror

        <label for="note">Catatan (opsional)</label>
        <textarea id="note" name="note" rows="2" placeholder="mis. rate naik karena permintaan buyer">{{ old('note') }}</textarea>
        @error('note') <p class="field-error">{{ $message }}</p> @enderror

        <div class="form-actions">
            <button type="submit" class="btn-gold btn-inline">Simpan Rate</button>
            <a href="{{ route('rates.index') }}" class="btn-outline btn-inline">Batal</a>
        </div>
    </form>

    <script>
        const unitEl = document.getElementById('unit_gold');
        const hargaEl = document.getElementById('price');
        const hintEl = document.getElementById('hint-rate');

        function hitungRate() {
            const unit = parseInt(unitEl.value) || 0;
            const harga = parseInt(hargaEl.value) || 0;

            if (unit > 0 && harga > 0) {
                const perSatu = harga / unit;
                hintEl.textContent = 'Rp ' + harga.toLocaleString('id-ID') + ' per ' + unit.toLocaleString('id-ID')
                    + ' gold (Rp ' + perSatu.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' per 1 gold)';
            } else {
                hintEl.textContent = '';
            }
        }

        unitEl.addEventListener('input', hitungRate);
        hargaEl.addEventListener('input', hitungRate);
        hitungRate();
    </script>
@endsection