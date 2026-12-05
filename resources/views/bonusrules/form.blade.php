@extends('layouts.app')

@section('title', $rule ? 'Edit Aturan Bonus' : 'Tambah Aturan Bonus')

@section('content')
    @php
        $isEdit = $rule !== null;
        $aktif = old() ? (bool) old('is_active') : ($isEdit ? $rule->is_active : true);
    @endphp

    <h1 class="greeting">{{ $isEdit ? 'Edit Aturan Bonus' : 'Tambah Aturan Bonus' }}</h1>
    <p class="muted">Satu tingkat bonus berlaku untuk farmer dengan skor di atas atau sama dengan skor minimalnya.</p>

    <form method="POST"
          action="{{ $isEdit ? route('bonusrules.update', $rule) : route('bonusrules.store') }}"
          class="form-card">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <label for="name">Nama tingkat</label>
        <input id="name" name="name" type="text" value="{{ old('name', $rule?->name) }}"
               placeholder="mis. Emas" required>
        @error('name') <p class="field-error">{{ $message }}</p> @enderror

        <div class="form-row">
            <div>
                <label for="min_score">Skor minimal (0 sampai 100)</label>
                <input id="min_score" name="min_score" type="number" min="0" max="100" step="0.01"
                       value="{{ old('min_score', $rule?->min_score) }}" required>
                @error('min_score') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="bonus_amount">Nominal bonus (Rp, opsional)</label>
                <input id="bonus_amount" name="bonus_amount" type="number" min="0" step="1"
                       value="{{ old('bonus_amount', $rule?->bonus_amount) }}">
                @error('bonus_amount') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label for="description">Deskripsi (opsional)</label>
        <textarea id="description" name="description" rows="2">{{ old('description', $rule?->description) }}</textarea>
        @error('description') <p class="field-error">{{ $message }}</p> @enderror

        <label class="check">
            <input type="checkbox" name="is_active" value="1" @checked($aktif)> Aturan aktif
        </label>

        <div class="form-actions">
            <button type="submit" class="btn-gold btn-inline">Simpan</button>
            <a href="{{ route('bonusrules.index') }}" class="btn-outline btn-inline">Batal</a>
        </div>
    </form>
@endsection