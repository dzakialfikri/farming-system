@extends('layouts.app')

@section('title', $criterion ? 'Edit Kriteria' : 'Tambah Kriteria')

@section('content')
    @php
        $isEdit = $criterion !== null;
        $aktif = old() ? (bool) old('is_active') : ($isEdit ? $criterion->is_active : true);
    @endphp

    <h1 class="greeting">{{ $isEdit ? 'Edit Kriteria' : 'Tambah Kriteria' }}</h1>
    <p class="muted">Pilih metrik yang dinilai dan tentukan bobotnya terhadap skor akhir.</p>

    <form method="POST"
          action="{{ $isEdit ? route('criteria.update', $criterion) : route('criteria.store') }}"
          class="form-card">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <label for="name">Nama kriteria</label>
        <input id="name" name="name" type="text" value="{{ old('name', $criterion?->name) }}"
               placeholder="mis. Pencapaian Target" required>
        @error('name') <p class="field-error">{{ $message }}</p> @enderror

        <label for="metric">Metrik yang dinilai</label>
        <select id="metric" name="metric" required>
            <option value="">- Pilih metrik -</option>
            @foreach ($metrik as $kunci => $m)
                <option value="{{ $kunci }}" data-deskripsi="{{ $m['deskripsi'] }}"
                    @disabled(in_array($kunci, $dipakai, true))
                    @selected(old('metric', $criterion?->metric) === $kunci)>
                    {{ $m['nama'] }}{{ in_array($kunci, $dipakai, true) ? ' (sudah dipakai)' : '' }}
                </option>
            @endforeach
        </select>
        <p class="hint" id="deskripsi-metrik"></p>
        @error('metric') <p class="field-error">{{ $message }}</p> @enderror

        <label for="weight">Bobot (1 sampai 100)</label>
        <input id="weight" name="weight" type="number" min="1" max="100" step="1"
               value="{{ old('weight', $criterion?->weight) }}" required>
        @error('weight') <p class="field-error">{{ $message }}</p> @enderror

        <label for="description">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="2">{{ old('description', $criterion?->description) }}</textarea>
        @error('description') <p class="field-error">{{ $message }}</p> @enderror

        <label class="check">
            <input type="checkbox" name="is_active" value="1" @checked($aktif)> Kriteria aktif
        </label>

        <div class="form-actions">
            <button type="submit" class="btn-gold btn-inline">Simpan</button>
            <a href="{{ route('criteria.index') }}" class="btn-outline btn-inline">Batal</a>
        </div>
    </form>

    <script>
        const metrikEl = document.getElementById('metric');
        const deskripsiEl = document.getElementById('deskripsi-metrik');

        function tampilkanDeskripsi() {
            const opsi = metrikEl.selectedOptions[0];
            deskripsiEl.textContent = opsi && opsi.dataset.deskripsi ? opsi.dataset.deskripsi : '';
        }

        metrikEl.addEventListener('change', tampilkanDeskripsi);
        tampilkanDeskripsi();
    </script>
@endsection