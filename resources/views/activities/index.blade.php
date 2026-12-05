@extends('layouts.app')

@section('title', 'Catat Aktivitas')

@section('content')
    @php
        $durasi = function ($mulai, $selesai) {
            if (! $selesai) return 'Berjalan';
            $menit = max(0, intdiv(\Carbon\Carbon::parse($selesai)->timestamp - \Carbon\Carbon::parse($mulai)->timestamp, 60));
            return intdiv($menit, 60) . ' j ' . ($menit % 60) . ' m';
        };
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Catat Aktivitas</h1>
            <p class="muted">Riwayat waktu bermain dan aktivitas farming Anda.</p>
        </div>
        <a href="{{ route('activities.create') }}" class="btn-gold btn-inline">+ Catat Aktivitas</a>
    </div>

    <form method="GET" action="{{ route('activities.index') }}" class="search-form wide">
        <select name="task_assignment_id">
            <option value="">Semua tugas</option>
            @foreach ($penugasan as $p)
                <option value="{{ $p->id }}" @selected((string) request('task_assignment_id') === (string) $p->id)>
                    {{ $tasks[$p->task_id]->title ?? 'Tugas #' . $p->id }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tugas</th>
                    <th>Mulai</th>
                    <th>Selesai</th>
                    <th>Durasi</th>
                    <th>Lokasi atau rute</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $l)
                    @php $p = $penugasanMap[$l->task_assignment_id] ?? null; @endphp
                    <tr>
                        <td>{{ $p ? ($tasks[$p->task_id]->title ?? '-') : '-' }}</td>
                        <td>{{ \Carbon\Carbon::parse($l->started_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $l->ended_at ? \Carbon\Carbon::parse($l->ended_at)->format('d/m/Y H:i') : '-' }}</td>
                        <td>
                            @if ($l->ended_at)
                                {{ $durasi($l->started_at, $l->ended_at) }}
                            @else
                                <span class="badge badge-run">Berjalan</span>
                            @endif
                        </td>
                        <td>{{ $l->location ?: '-' }}</td>
                        <td>{{ $l->notes ?: '-' }}</td>
                        <td>
                            <a href="{{ route('activities.edit', $l) }}" class="btn-outline btn-inline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada aktivitas yang dicatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection