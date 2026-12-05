@php
    $isEdit = $result !== null;

    $jamAwal = $isEdit ? intdiv($result->duration_minutes, 60) : '';
    $menitAwal = $isEdit ? $result->duration_minutes % 60 : '';

    $pEdit = $isEdit ? \App\Models\TaskAssignment::find($result->task_assignment_id) : null;
    $tEdit = $pEdit ? ($tasks[$pEdit->task_id] ?? null) : null;
    $mEdit = $tEdit ? ($materials[$tEdit->material_id] ?? null) : null;
    $satuanAwal = $mEdit?->unit ?? '';
@endphp

@if (! $isEdit && $penugasan->isEmpty())
    <div class="alert alert-danger">
        Belum ada tugas yang sedang dikerjakan. Mulai tugas dulu di
        <a href="{{ route('mytasks.index') }}" style="color: inherit; text-decoration: underline;">Tugas Saya</a>.
    </div>
@endif

<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('results.update', $result) : route('results.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="task_assignment_id">Tugas</label>
    @if ($isEdit)
        <div class="readonly-box">{{ $tEdit?->title ?? '-' }}</div>
    @else
        <select id="task_assignment_id" name="task_assignment_id" required>
            <option value="">- Pilih tugas -</option>
            @foreach ($penugasan as $p)
                @php
                    $t = $tasks[$p->task_id] ?? null;
                    $m = $t ? ($materials[$t->material_id] ?? null) : null;
                @endphp
                <option value="{{ $p->id }}" data-unit="{{ $m?->unit }}"
                    @selected((string) old('task_assignment_id', request('task_assignment_id')) === (string) $p->id)>
                    {{ $t?->title ?? 'Tugas #' . $p->id }}{{ $p->status === 'selesai' ? ' (selesai)' : '' }}
                </option>
            @endforeach
        </select>
        @error('task_assignment_id') <p class="field-error">{{ $message }}</p> @enderror
    @endif

    <label for="amount">Jumlah hasil</label>
    <div class="input-group">
        <input id="amount" name="amount" type="number" min="1" step="1"
               value="{{ old('amount', $result?->amount) }}" required>
        <span class="unit-label" id="unit-label">{{ $satuanAwal }}</span>
    </div>
    @error('amount') <p class="field-error">{{ $message }}</p> @enderror

    <div class="form-row">
        <div>
            <label for="hours">Durasi main (jam)</label>
            <input id="hours" name="hours" type="number" min="0" max="99" step="1"
                   value="{{ old('hours', $jamAwal !== '' ? $jamAwal : 0) }}" required>
            @error('hours') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="minutes">Menit</label>
            <input id="minutes" name="minutes" type="number" min="0" max="59" step="1"
                   value="{{ old('minutes', $menitAwal !== '' ? $menitAwal : 0) }}" required>
            @error('minutes') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>
    <p class="hint" id="per-jam"></p>

    <label for="proof">Bukti screenshot{{ $isEdit ? ' (kosongkan jika tidak diganti)' : '' }}</label>
    <input id="proof" name="proof" type="file" accept="image/png,image/jpeg,image/webp" {{ $isEdit ? '' : 'required' }}>
    @error('proof') <p class="field-error">{{ $message }}</p> @enderror

    @if ($isEdit && $result->proof_path)
        <img src="{{ route('results.proof', $result) }}" alt="Bukti saat ini" class="thumb-lg">
    @endif
    <img id="pratinjau" alt="Pratinjau bukti" class="thumb-lg" hidden>

    <label for="notes">Catatan (opsional)</label>
    <textarea id="notes" name="notes" rows="3">{{ old('notes', $result?->notes) }}</textarea>
    @error('notes') <p class="field-error">{{ $message }}</p> @enderror

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">{{ $isEdit ? 'Simpan' : 'Kirim Laporan' }}</button>
        <a href="{{ route('results.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>

<script>
    const tugasEl = document.getElementById('task_assignment_id');
    const jumlahEl = document.getElementById('amount');
    const jamEl = document.getElementById('hours');
    const menitEl = document.getElementById('minutes');
    const satuanEl = document.getElementById('unit-label');
    const perJamEl = document.getElementById('per-jam');
    const buktiEl = document.getElementById('proof');
    const pratinjauEl = document.getElementById('pratinjau');

    function ambilSatuan() {
        if (tugasEl) {
            const opsi = tugasEl.selectedOptions[0];
            return opsi && opsi.dataset.unit ? opsi.dataset.unit : '';
        }
        return satuanEl.textContent.trim();
    }

    function hitung() {
        if (tugasEl) satuanEl.textContent = ambilSatuan();

        const jumlah = parseFloat(jumlahEl.value) || 0;
        const menit = (parseInt(jamEl.value) || 0) * 60 + (parseInt(menitEl.value) || 0);

        if (jumlah > 0 && menit > 0) {
            const perJam = Math.round(jumlah / (menit / 60));
            perJamEl.textContent = 'Perkiraan per jam: ' + perJam.toLocaleString('id-ID') + ' ' + ambilSatuan();
        } else {
            perJamEl.textContent = '';
        }
    }

    [jumlahEl, jamEl, menitEl].forEach((el) => el.addEventListener('input', hitung));
    if (tugasEl) tugasEl.addEventListener('change', hitung);

    buktiEl.addEventListener('change', () => {
        const berkas = buktiEl.files[0];
        if (berkas) {
            pratinjauEl.src = URL.createObjectURL(berkas);
            pratinjauEl.hidden = false;
        } else {
            pratinjauEl.hidden = true;
        }
    });

    hitung();
</script>