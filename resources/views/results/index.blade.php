@extends('layouts.app')

@section('title', 'Lapor Hasil')

@section('content')
    @php
        $labelStatus = [
            'menunggu' => 'Menunggu verifikasi',
            'terverifikasi' => 'Terverifikasi',
            'ditolak' => 'Ditolak',
        ];
        $kelasStatus = [
            'menunggu' => 'badge-wait',
            'terverifikasi' => 'badge-on',
            'ditolak' => 'badge-off',
        ];
        $durasi = fn ($menit) => intdiv($menit, 60) . ' j ' . ($menit % 60) . ' m';
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Lapor Hasil</h1>
            <p class="muted">Laporan hasil farming beserta bukti screenshot.</p>
        </div>
        <a href="{{ route('results.create') }}" class="btn-gold btn-inline">+ Lapor Hasil</a>
    </div>

    <form method="GET" action="{{ route('results.index') }}" class="search-form">
        <select name="status">
            <option value="">Semua status</option>
            @foreach ($labelStatus as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tugas</th>
                    <th>Hasil</th>
                    <th>Durasi</th>
                    <th>Per jam</th>
                    <th>Bukti</th>
                    <th>Status</th>
                    <th>Dikirim</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($results as $r)
                    @php
                        $p = $penugasanMap[$r->task_assignment_id] ?? null;
                        $t = $p ? ($tasks[$p->task_id] ?? null) : null;
                        $m = $materials[$r->material_id] ?? null;
                        $perJam = $r->duration_minutes > 0 ? round($r->amount / ($r->duration_minutes / 60)) : 0;
                    @endphp
                    <tr>
                        <td>{{ $t?->title ?? '-' }}</td>
                        <td>{{ number_format($r->amount, 0, ',', '.') }} {{ $m?->unit }}</td>
                        <td>{{ $durasi($r->duration_minutes) }}</td>
                        <td>{{ number_format($perJam, 0, ',', '.') }} {{ $m?->unit }}</td>
                        <td>
                            @if ($r->proof_path)
                                <a href="{{ route('results.proof', $r) }}" target="_blank">
                                    <img src="{{ route('results.proof', $r) }}" alt="Bukti" class="thumb">
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $kelasStatus[$r->status] ?? '' }}">{{ $labelStatus[$r->status] ?? $r->status }}</span>
                            @if ($r->status === 'ditolak' && $r->reject_reason)
                                <p class="reject-note">Alasan: {{ $r->reject_reason }}</p>
                            @endif
                        </td>
                        <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            @if ($r->status === 'terverifikasi')
                                <span class="small">Terkunci</span>
                            @else
                                <a href="{{ route('results.edit', $r) }}" class="btn-outline btn-inline">
                                    {{ $r->status === 'ditolak' ? 'Kirim ulang' : 'Edit' }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada hasil yang dilaporkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection