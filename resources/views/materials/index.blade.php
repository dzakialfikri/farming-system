@extends('layouts.app')

@section('title', 'Material')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Data Material</h1>
            <p class="muted">Jenis hasil farming beserta satuannya, dikelompokkan per game.</p>
        </div>
        <a href="{{ route('materials.create') }}" class="btn-gold btn-inline">+ Tambah Material</a>
    </div>

    <form method="GET" action="{{ route('materials.index') }}" class="search-form wide">
        <select name="game_id">
            <option value="">Semua game</option>
            @foreach ($games as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('game_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama material">
        <button type="submit" class="btn-outline btn-inline">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama material</th>
                    <th>Game</th>
                    <th>Satuan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($materials as $m)
                    <tr>
                        <td>{{ $m->name }}</td>
                        <td>{{ $games[$m->game_id] ?? '-' }}</td>
                        <td>{{ $m->unit }}</td>
                        <td>
                            @if ($m->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('materials.edit', $m) }}" class="btn-outline btn-inline">Edit</a>
                                <form method="POST" action="{{ route('materials.toggle', $m) }}"
                                      onsubmit="return confirm('Ubah status material {{ $m->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline {{ $m->is_active ? 'danger' : '' }}">
                                        {{ $m->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada material.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection