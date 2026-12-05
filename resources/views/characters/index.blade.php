@extends('layouts.app')

@section('title', 'Karakter')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Data Karakter</h1>
            <p class="muted">Karakter yang dipakai farming, dikelompokkan per game.</p>
        </div>
        <a href="{{ route('characters.create') }}" class="btn-gold btn-inline">+ Tambah Karakter</a>
    </div>

    <form method="GET" action="{{ route('characters.index') }}" class="search-form wide">
        <select name="game_id">
            <option value="">Semua game</option>
            @foreach ($games as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('game_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama karakter">
        <button type="submit" class="btn-outline btn-inline">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama karakter</th>
                    <th>Game</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($characters as $c)
                    <tr>
                        <td>
                            {{ $c->name }}
                            @if ($c->notes)
                                <br><span class="small">{{ $c->notes }}</span>
                            @endif
                        </td>
                        <td>{{ $games[$c->game_id] ?? '-' }}</td>
                        <td>
                            @if ($c->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('characters.edit', $c) }}" class="btn-outline btn-inline">Edit</a>
                                <form method="POST" action="{{ route('characters.toggle', $c) }}"
                                      onsubmit="return confirm('Ubah status karakter {{ $c->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline {{ $c->is_active ? 'danger' : '' }}">
                                        {{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum ada karakter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection