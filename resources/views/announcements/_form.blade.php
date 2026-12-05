@php
    $isEdit = $announcement !== null;
    $terbit = old() ? (bool) old('publish') : ($isEdit ? $announcement->published_at !== null : true);
    $sematkan = old() ? (bool) old('is_pinned') : ($isEdit ? (bool) $announcement->is_pinned : false);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('announcements.update', $announcement) : route('announcements.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="title">Judul</label>
    <input id="title" name="title" type="text" value="{{ old('title', $announcement?->title) }}"
           placeholder="mis. Update patch Midnight" required>
    @error('title') <p class="field-error">{{ $message }}</p> @enderror

    <label for="category">Kategori</label>
    <select id="category" name="category" required>
        @foreach ($kategori as $nilai => $label)
            <option value="{{ $nilai }}" @selected(old('category', $announcement?->category ?? 'umum') === $nilai)>{{ $label }}</option>
        @endforeach
    </select>
    @error('category') <p class="field-error">{{ $message }}</p> @enderror

    <label for="body">Isi pengumuman</label>
    <textarea id="body" name="body" rows="8" required>{{ old('body', $announcement?->body) }}</textarea>
    @error('body') <p class="field-error">{{ $message }}</p> @enderror

    <label class="check">
        <input type="checkbox" name="is_pinned" value="1" @checked($sematkan)> Sematkan di bagian atas
    </label>

    <label class="check">
        <input type="checkbox" name="publish" value="1" @checked($terbit)> Terbitkan (terlihat oleh Farmer)
    </label>

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">Simpan</button>
        <a href="{{ route('announcements.manage') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>