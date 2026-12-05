@extends('layouts.app')

@section('title', 'Tugas dan Target')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Tugas dan Target</h1>
            <p class="muted">Tugas farming beserta target jumlahnya. Tugas dibagikan ke farmer oleh Supervisor.</p>
        </div>
        <a href="{{ route('tasks.create') }}" class="btn-gold btn-inline">+ Tambah Tugas</a>
    </div>

    <form method="GET" action="{{ route('tasks.index') }}" class="search-form wide">
        <select name="game_id">
            <option value="">Semua game</option>
            @foreach ($games as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('game_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama tugas">
        <button type="submit" class="btn-outline btn-inline">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tugas</th>
                    <th>Game</th>
                    <th>Material</th>
                    <th>Target</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tasks as $t)
                    @php $m = $materials[$t->material_id] ?? null; @endphp
                    <tr>
                        <td>
                            {{ $t->title }}
                            @if ($t->description)
                                <br><span class="small">{{ $t->description }}</span>
                            @endif
                        </td>
                        <td>{{ $games[$t->game_id] ?? '-' }}</td>
                        <td>{{ $m?->name ?? '-' }}</td>
                        <td>{{ number_format($t->target_amount, 0, ',', '.') }} {{ $m?->unit }}</td>
                        <td>
                            @if ($t->start_date || $t->due_date)
                                {{ $t->start_date ? \Carbon\Carbon::parse($t->start_date)->format('d/m/Y') : '...' }}
                                &ndash;
                                {{ $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d/m/Y') : '...' }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if ($t->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('tasks.edit', $t) }}" class="btn-outline btn-inline">Edit</a>
                                <form method="POST" action="{{ route('tasks.toggle', $t) }}"
                                      onsubmit="return confirm('Ubah status tugas {{ $t->title }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline {{ $t->is_active ? 'danger' : '' }}">
                                        {{ $t->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada tugas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection