@php
    $isEdit = $sale !== null;

    $dataGame = [];
    foreach ($games as $g) {
        $r = $rateSaatIni[$g->id] ?? null;
        $dataGame[$g->id] = [
            'unit' => $r?->unit_gold,
            'price' => $r?->price,
            'saldo' => $saldo[$g->id]['saldo'] ?? 0,
        ];
    }

    if ($isEdit) {
        $dataGame[$sale->game_id] = $dataGame[$sale->game_id] ?? [
            'unit' => null,
            'price' => null,
            'saldo' => $saldo[$sale->game_id]['saldo'] ?? 0,
        ];
    }

    $waktu = old('sold_at', $isEdit
        ? \Carbon\Carbon::parse($sale->sold_at)->format('Y-m-d\TH:i')
        : now()->format('Y-m-d\TH:i'));
@endphp

@if (! $isEdit && $games->isEmpty())
    <div class="alert alert-danger">Belum ada game aktif.</div>
@endif

<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('sales.update', $sale) : route('sales.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="game_id">Game</label>
    @if ($isEdit)
        <div class="readonly-box">{{ $allGames[$sale->game_id] ?? '-' }}</div>
        <input type="hidden" id="game_id" value="{{ $sale->game_id }}">
    @else
        <select id="game_id" name="game_id" required>
            <option value="">- Pilih game -</option>
            @foreach ($games as $g)
                <option value="{{ $g->id }}" @selected((string) old('game_id') === (string) $g->id)>{{ $g->name }}</option>
            @endforeach
        </select>
        @error('game_id') <p class="field-error">{{ $message }}</p> @enderror
    @endif

    <label for="buyer_name">Nama pembeli</label>
    <input id="buyer_name" name="buyer_name" type="text" value="{{ old('buyer_name', $sale?->buyer_name) }}" required>
    @error('buyer_name') <p class="field-error">{{ $message }}</p> @enderror

    <label for="gold_amount">Jumlah gold yang dijual</label>
    <input id="gold_amount" name="gold_amount" type="number" min="1" step="1"
           value="{{ old('gold_amount', $sale?->gold_amount) }}" required>
    <p class="hint" id="hint-saldo"></p>
    @error('gold_amount') <p class="field-error">{{ $message }}</p> @enderror

    <div class="form-row">
        <div>
            <label for="unit_gold">Per berapa gold</label>
            <input id="unit_gold" name="unit_gold" type="number" min="1" step="1"
                   value="{{ old('unit_gold', $sale?->unit_gold ?? 1000) }}" required>
            @error('unit_gold') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="price">Harga (Rp)</label>
            <input id="price" name="price" type="number" min="1" step="1"
                   value="{{ old('price', $sale?->price) }}" required>
            @error('price') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>
    <p class="hint" id="hint-rate"></p>
    <p class="hint" id="hint-total"></p>

    <label for="sold_at">Waktu penjualan</label>
    <input id="sold_at" name="sold_at" type="datetime-local" value="{{ $waktu }}" required>
    @error('sold_at') <p class="field-error">{{ $message }}</p> @enderror

    <label for="payment_status">Status bayar</label>
    <select id="payment_status" name="payment_status" required>
        <option value="belum_dibayar" @selected(old('payment_status', $sale?->payment_status ?? 'belum_dibayar') === 'belum_dibayar')>Belum dibayar</option>
        <option value="lunas" @selected(old('payment_status', $sale?->payment_status) === 'lunas')>Lunas</option>
    </select>
    @error('payment_status') <p class="field-error">{{ $message }}</p> @enderror

    <label for="proof">Bukti pembayaran (opsional){{ $isEdit ? ', kosongkan jika tidak diganti' : '' }}</label>
    <input id="proof" name="proof" type="file" accept="image/png,image/jpeg,image/webp">
    @error('proof') <p class="field-error">{{ $message }}</p> @enderror

    @if ($isEdit && $sale->proof_path)
        <img src="{{ route('sales.proof', $sale) }}" alt="Bukti saat ini" class="thumb-lg">
    @endif
    <img id="pratinjau" alt="Pratinjau bukti" class="thumb-lg" hidden>

    <label for="notes">Catatan (opsional)</label>
    <textarea id="notes" name="notes" rows="2" placeholder="mis. transfer bank, kontak buyer">{{ old('notes', $sale?->notes) }}</textarea>
    @error('notes') <p class="field-error">{{ $message }}</p> @enderror

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">{{ $isEdit ? 'Simpan' : 'Catat Penjualan' }}</button>
        <a href="{{ route('sales.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>

<script>
    const dataGame = @json($dataGame);
    const adalahEdit = {{ $isEdit ? 'true' : 'false' }};

    const gameEl = document.getElementById('game_id');
    const goldEl = document.getElementById('gold_amount');
    const unitEl = document.getElementById('unit_gold');
    const hargaEl = document.getElementById('price');
    const saldoHint = document.getElementById('hint-saldo');
    const rateHint = document.getElementById('hint-rate');
    const totalHint = document.getElementById('hint-total');
    const buktiEl = document.getElementById('proof');
    const pratinjauEl = document.getElementById('pratinjau');

    const format = (n) => Number(n).toLocaleString('id-ID');

    function ambilRateGame() {
        const info = dataGame[gameEl.value];
        if (!adalahEdit && info && info.price) {
            unitEl.value = info.unit;
            hargaEl.value = info.price;
        }
        hitung();
    }

    function hitung() {
        const info = dataGame[gameEl.value];
        const gold = parseInt(goldEl.value) || 0;
        const unit = parseInt(unitEl.value) || 0;
        const harga = parseInt(hargaEl.value) || 0;

        if (info) {
            saldoHint.textContent = 'Saldo tersedia: ' + format(info.saldo) + ' gold'
                + (gold > info.saldo ? ' (jumlah melebihi saldo)' : '');
        } else {
            saldoHint.textContent = '';
        }

        if (unit > 0 && harga > 0) {
            rateHint.textContent = 'Rate: Rp ' + format(harga) + ' per ' + format(unit) + ' gold';
        } else {
            rateHint.textContent = '';
        }

        if (gold > 0 && unit > 0 && harga > 0) {
            totalHint.textContent = 'Total: Rp ' + format(Math.round((gold * harga) / unit));
        } else {
            totalHint.textContent = '';
        }
    }

    gameEl.addEventListener('change', ambilRateGame);
    [goldEl, unitEl, hargaEl].forEach((el) => el.addEventListener('input', hitung));

    buktiEl.addEventListener('change', () => {
        const berkas = buktiEl.files[0];
        if (berkas) {
            pratinjauEl.src = URL.createObjectURL(berkas);
            pratinjauEl.hidden = false;
        } else {
            pratinjauEl.hidden = true;
        }
    });

    if (gameEl.value && !hargaEl.value) {
        ambilRateGame();
    } else {
        hitung();
    }
</script>