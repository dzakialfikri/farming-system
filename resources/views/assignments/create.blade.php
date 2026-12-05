@extends('layouts.app')

@section('title', 'Bagi Tugas')

@section('content')
    <h1 class="greeting">Bagi Tugas</h1>
    <p class="muted">Pilih tugas, farmer di tim Anda, dan karakter yang dipakai.</p>

    @if ($farmers->isEmpty())
        <div class="alert alert-danger">Belum ada farmer aktif di tim Anda. Minta Owner menambahkan farmer dan memilih Anda sebagai supervisornya.</div>
    @endif

    <form method="POST" action="{{ route('assignments.store') }}" class="form-card">
        @csrf

        <label for="task_id">Tugas</label>
        <select id="task_id" name="task_id" required>
            <option value="">- Pilih tugas -</option>
            @foreach ($tasks as $t)
                @php
                    $m = $materials[$t->material_id] ?? null;
                    $info = 'Target ' . number_format($t->target_amount, 0, ',', '.') . ' ' . ($m?->unit ?? '')
                        . ($t->due_date ? ' | tenggat ' . \Carbon\Carbon::parse($t->due_date)->format('d/m/Y') : '');
                @endphp
                <option value="{{ $t->id }}" data-game="{{ $t->game_id }}" data-info="{{ $info }}"
                    @selected((string) old('task_id') === (string) $t->id)>{{ $t->title }}</option>
            @endforeach
        </select>
        <p class="hint" id="info-tugas"></p>
        @error('task_id') <p class="field-error">{{ $message }}</p> @enderror

        <label for="farmer_id">Farmer</label>
        <select id="farmer_id" name="farmer_id" required>
            <option value="">- Pilih farmer -</option>
            @foreach ($farmers as $f)
                <option value="{{ $f->id }}" @selected((string) old('farmer_id') === (string) $f->id)>{{ $f->name }}</option>
            @endforeach
        </select>
        @error('farmer_id') <p class="field-error">{{ $message }}</p> @enderror

        <label for="character_id">Karakter (opsional)</label>
        <select id="character_id" name="character_id">
            <option value="">- Tanpa karakter -</option>
            @foreach ($characters as $c)
                <option value="{{ $c->id }}" data-game="{{ $c->game_id }}"
                    @selected((string) old('character_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        @error('character_id') <p class="field-error">{{ $message }}</p> @enderror

        <div class="form-actions">
            <button type="submit" class="btn-gold btn-inline">Bagikan</button>
            <a href="{{ route('assignments.index') }}" class="btn-outline btn-inline">Batal</a>
        </div>
    </form>

    <script>
        const tugasSelect = document.getElementById('task_id');
        const karakterSelect = document.getElementById('character_id');
        const infoTugas = document.getElementById('info-tugas');

        function aturKarakter() {
            const opsiTugas = tugasSelect.selectedOptions[0];
            const gameId = opsiTugas ? opsiTugas.dataset.game : '';
            infoTugas.textContent = opsiTugas && opsiTugas.dataset.info ? opsiTugas.dataset.info : '';

            let pilihanMasihValid = false;
            Array.from(karakterSelect.options).forEach((opsi) => {
                if (!opsi.value) return;
                const cocok = opsi.dataset.game === gameId;
                opsi.hidden = !cocok;
                opsi.disabled = !cocok;
                if (cocok && opsi.selected) pilihanMasihValid = true;
            });

            if (!pilihanMasihValid) karakterSelect.value = '';
        }

        tugasSelect.addEventListener('change', aturKarakter);
        aturKarakter();
    </script>
@endsection