@extends('layouts.app')

@section('title', 'Karyawan')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Data Karyawan</h1>
            <p class="muted">Kelola akun Supervisor dan Farmer.</p>
        </div>
        <a href="{{ route('employees.create') }}" class="btn-gold btn-inline">+ Tambah Karyawan</a>
    </div>

    <form method="GET" action="{{ route('employees.index') }}" class="search-form">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau username">
        <button type="submit" class="btn-outline btn-inline">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Peran</th>
                    <th>Supervisor</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $e)
                    <tr>
                        <td>{{ $e->name }}<br><span class="small">{{ $e->email }}</span></td>
                        <td>{{ $e->username }}</td>
                        <td>{{ ucfirst($e->role) }}</td>
                        <td>{{ $supervisors[$e->supervisor_id] ?? '-' }}</td>
                        <td>
                            @if ($e->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('employees.edit', $e) }}" class="btn-outline btn-inline">Edit</a>
                                <form method="POST" action="{{ route('employees.toggle', $e) }}"
                                      onsubmit="return confirm('Ubah status akun {{ $e->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline {{ $e->is_active ? 'danger' : '' }}">
                                        {{ $e->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada karyawan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection