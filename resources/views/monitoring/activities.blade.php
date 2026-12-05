@extends('layouts.app')

@section('title', 'Aktivitas Farmer')

@section('content')
    @php
        $durasi = fn ($menit) => intdiv($menit, 60) . ' j ' . ($menit % 60) . ' m';
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Aktivitas Farmer</h1>
            <p class="muted">Pantau kegiatan farmer di tim Anda.</p>
        </div>
    </div>

    @if ($ringkasan->isEmpty())
        <div class="card">
            <p class="empty">Belum ada farmer di tim Anda. Tambahkan lewat menu Tim Farmer.</p>
        </div>
    @else
        <div class="task-grid">
            @foreach ($ringkasan as $r)
                <article class="task-card">
                    <div class="task-head">
                        <h3 class="task-title">{{ $r['farmer']->name }}</h3>
                        @if (! $r['farmer']->is_active)
                            <span class="badge badge-off">Nonaktif</span>
                        @elseif ($r['sedang'] > 0)
                            <span class="badge badge-run">Sedang bekerja</span>
                        @else
                            <span class="badge badge-wait">Tidak ada tugas berjalan</span>
                        @endif
                    </div>

                    <ul class="task-meta">
                        <li>Sedang dikerjakan: <strong>{{ $r['sedang'] }}</strong></li>
                        <li>Belum dikerjakan: <strong>{{ $r['belum'] }}</strong></li>
                        <li>Selesai: <strong>{{ $r['selesai'] }}</strong></li>
                        <li>Aktivitas terakhir:
                            <strong>{{ $r['terakhir'] ? \Carbon\Carbon::parse($r['terakhir'])->format('d/m/Y H:i') : 'belum ada' }}</strong>
                        </li>
                        <li>Durasi main 7 hari: <strong>{{ $durasi($r['menit7']) }}</strong></li>
                        <li>Hasil menunggu verifikasi:
                            <strong>{{ $r['menunggu'] }}</strong>
                            @if ($r['menunggu'] > 0)
                                &middot; <a href="{{ route('verifications.index', ['farmer_id' => $r['farmer']->id]) }}"
                                            style="color: var(--gold);">Periksa</a>
                            @endif
                        </li>
                    </ul>
                </article>
            @endforeach
        </div>
    @endif

    <h2 class="section-title">Catatan aktivitas</h2>

    <form method="GET" action="{{ route('monitor.activities') }}" class="search-form xwide">
        <select name="farmer_id">
            <option value="">Semua farmer</option>
            @foreach ($farmers as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('farmer_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Farmer</th>
                    <th>Tugas</th>
                    <th>Mulai</th>
                    <th>Selesai</th>
                    <th>Durasi</th>
                    <th>Lokasi atau rute</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $l)
                    @php
                        $p = $penugasanMap[$l->task_assignment_id] ?? null;
                        $t = $p ? ($tasks[$p->task_id] ?? null) : null;
                    @endphp
                    <tr>
                        <td>{{ $p ? ($farmers[$p->farmer_id] ?? '-') : '-' }}</td>
                        <td>{{ $t?->title ?? '-' }}</td>
                        <td>{{ \Carbon\Carbon::parse($l->started_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $l->ended_at ? \Carbon\Carbon::parse($l->ended_at)->format('d/m/Y H:i') : '-' }}</td>
                        <td>
                            @if ($l->ended_at)
                                {{ $durasi($l->menit) }}
                            @else
                                <span class="badge badge-run">Berjalan</span>
                            @endif
                        </td>
                        <td>{{ $l->location ?: '-' }}</td>
                        <td>{{ $l->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Tidak ada aktivitas pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection