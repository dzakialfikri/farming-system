@php
    $isEdit = $user !== null;
    $aktif = old() ? (bool) old('is_active') : ($isEdit ? $user->is_active : true);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('employees.update', $user) : route('employees.store') }}"
      class="form-card">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label for="name">Nama lengkap</label>
    <input id="name" name="name" type="text" value="{{ old('name', $user?->name) }}" required>
    @error('name') <p class="field-error">{{ $message }}</p> @enderror

    <label for="username">Username</label>
    <input id="username" name="username" type="text" value="{{ old('username', $user?->username) }}" required>
    @error('username') <p class="field-error">{{ $message }}</p> @enderror

    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" required>
    @error('email') <p class="field-error">{{ $message }}</p> @enderror

    <label for="role">Peran</label>
    <select id="role" name="role" required>
        <option value="farmer" @selected(old('role', $user?->role ?? 'farmer') === 'farmer')>Farmer</option>
        <option value="supervisor" @selected(old('role', $user?->role) === 'supervisor')>Supervisor</option>
    </select>
    @error('role') <p class="field-error">{{ $message }}</p> @enderror

    <div id="supervisor-box">
        <label for="supervisor_id">Supervisor (atasan)</label>
        <select id="supervisor_id" name="supervisor_id">
            <option value="">- Pilih supervisor -</option>
            @foreach ($supervisors as $s)
                <option value="{{ $s->id }}"
                    @selected((string) old('supervisor_id', $user?->supervisor_id) === (string) $s->id)>
                    {{ $s->name }}
                </option>
            @endforeach
        </select>
        @error('supervisor_id') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <label for="password">Password{{ $isEdit ? ' (kosongkan jika tidak diubah)' : '' }}</label>
    <input id="password" name="password" type="password" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
    @error('password') <p class="field-error">{{ $message }}</p> @enderror

    <label class="check">
        <input type="checkbox" name="is_active" value="1" @checked($aktif)> Akun aktif
    </label>

    <div class="form-actions">
        <button type="submit" class="btn-gold btn-inline">Simpan</button>
        <a href="{{ route('employees.index') }}" class="btn-outline btn-inline">Batal</a>
    </div>
</form>

<script>
    const roleSelect = document.getElementById('role');
    const supervisorBox = document.getElementById('supervisor-box');
    const aturSupervisor = () => {
        supervisorBox.style.display = roleSelect.value === 'farmer' ? 'block' : 'none';
    };
    roleSelect.addEventListener('change', aturSupervisor);
    aturSupervisor();
</script>