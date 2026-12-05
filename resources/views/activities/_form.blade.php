@php
    $isEdit = $log !== null;
    $waktu = fn ($nilai) => $nilai ? \Carbon\Carbon::parse($nilai)->format('Y-m-d\TH:i') : '';
    $nilaiMulai = old('started_at', $isEdit ? $waktu($log->started_at) : now()->format('Y-m-d\TH:i'));
    $nilaiSelesai = old('ended_at', $isEdit ? $waktu($log->ended_at) : '');
@endphp

@if (! $isEdit && $penugasan->isEmpty())
    <div class="alert alert-danger">
        Tidak ada tugas yang sedang dikerjakan. Mulai tugas dulu di
        <a href="{{ route('mytasks.index') }}" style="color: inherit; text-decoration: underline;">Tugas Saya</a>.
    </div>
@endif

<form method="POST"
      action="{{ $isEdit ? route('activities.update', $log) : route('activities.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="task_assignment_id">Tugas</label>
    @if ($isEdit)
        @php $pEdit = \App\Models\TaskAssignment::find($log->task_assignment_id); @endphp
        <div class="readonly-box">{{ $pEdit ? ($tasks[$pEdit->task_id]->title ?? '-') : '-' }}</div>
    @else
        <select id="task_assignment_id" name="task_assignment_id" required>
            <option value="">- Pilih tugas -</option>
            @foreach ($penugasan as $p)
                <option value="{{ $p->id }}" @selected((string) old('task_assignment_id') === (string) $p->id)>
                    {{ $tasks[$p->task_id]->title ?? 'Tugas #' . $p->id }}
                    @if ($p->character_id) - {{ $characters[$p->character_id] ?? '' }} @endif
                </option>
            @endforeach
        </select>
        @error('task_assignment_id') <p class="field-error">{{ $message }}</p> @enderror
    @endif

    <div class="form-row">
        <div>
            <label for="started_at">Waktu mulai</label>
            <input id="started_at" name="started_at" type="datetime-local" value="{{ $nilaiMulai }}" required>
            @error('started_at') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="ended_at">Waktu selesai (kosongkan jika masih berjalan)</label>
            <input id="ended_at" name="ended_at" type="datetime-local" value="{{ $nilaiSelesai }}">
            @error('ended_at') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <label for="location">Lokasi atau rute (opsional)</label>
    <input id="location" name="location" type="text" value="{{ old('location', $log?->location) }}"
           placeholder="mis. Zona farming utara, rute Void">
    @error('location') <p class="field-error">{{ $message }}</p> @enderror

    <label for="notes">Catatan atau kendala (opsional)</label>
    <textarea id="notes" name="notes" rows="3">{{ old('notes', $log?->notes) }}</textarea>
    @error('notes') <p class="field-error">{{ $message }}</p> @enderror

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">Simpan</button>
        <a href="{{ route('activities.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>