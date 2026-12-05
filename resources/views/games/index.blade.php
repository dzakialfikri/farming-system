@extends('layouts.app')

@section('title', 'Game')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Data Game</h1>
            <p class="muted">Daftar game yang digarap. Dipakai oleh karakter, material, tugas, dan rate gold.</p>
        </div>
        <a href="{{ route('games.create') }}" class="btn-gold btn-inline">+ Tambah Game</a>
    </div>

    <form method="GET" action="{{ route('games.index') }}" class="search-form">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama game">
        <button type="submit" class="btn-outline btn-inline">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama game</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($games as $g)
                    <tr>
                        <td>
                            {{ $g->name }}
                            @if ($g->description)
                                <br><span class="small">{{ $g->description }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($g->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('games.edit', $g) }}" class="btn-outline btn-inline">Edit</a>
                                <form method="POST" action="{{ route('games.toggle', $g) }}"
                                      onsubmit="return confirm('Ubah status game {{ $g->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline {{ $g->is_active ? 'danger' : '' }}">
                                        {{ $g->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada game.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection