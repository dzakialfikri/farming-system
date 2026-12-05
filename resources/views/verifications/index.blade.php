@extends('layouts.app')

@section('title', 'Verifikasi Hasil')

@section('content')
    @php
        $labelStatus = [
            'menunggu' => 'Menunggu verifikasi',
            'terverifikasi' => 'Terverifikasi',
            'ditolak' => 'Ditolak',
            'semua' => 'Semua status',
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
            <h1 class="greeting">Verifikasi Hasil</h1>
            <p class="muted">Periksa laporan hasil farming dari farmer di tim Anda.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('verifications.index') }}" class="search-form wide">
        <select name="status">
            @foreach ($labelStatus as $nilai => $label)
                <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="farmer_id">
            <option value="">Semua farmer</option>
            @foreach ($farmers as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('farmer_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Farmer</th>
                    <th>Tugas</th>
                    <th>Hasil</th>
                    <th>Durasi</th>
                    <th>Per jam</th>
                    <th>Bukti</th>
                    <th>Dikirim</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($results as $r)
                    @php
                        $p = $penugasan[$r->task_assignment_id] ?? null;
                        $t = $p ? ($tasks[$p->task_id] ?? null) : null;
                        $m = $materials[$r->material_id] ?? null;
                        $perJam = $r->duration_minutes > 0 ? round($r->amount / ($r->duration_minutes / 60)) : 0;
                    @endphp
                    <tr>
                        <td>{{ $p ? ($farmers[$p->farmer_id] ?? '-') : '-' }}</td>
                        <td>{{ $t?->title ?? '-' }}</td>
                        <td>{{ number_format($r->amount, 0, ',', '.') }} {{ $m?->unit }}</td>
                        <td>{{ $durasi($r->duration_minutes) }}</td>
                        <td>{{ number_format($perJam, 0, ',', '.') }} {{ $m?->unit }}</td>
                        <td>
                            @if ($r->proof_path)
                                <a href="{{ route('verifications.show', $r) }}">
                                    <img src="{{ route('results.proof', $r) }}" alt="Bukti" class="thumb">
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                        <td><span class="badge {{ $kelasStatus[$r->status] ?? '' }}">{{ $labelStatus[$r->status] ?? $r->status }}</span></td>
                        <td>
                            @if ($r->status === 'menunggu')
                                <a href="{{ route('verifications.show', $r) }}" class="btn-gold btn-inline">Periksa</a>
                            @else
                                <a href="{{ route('verifications.show', $r) }}" class="btn-outline btn-inline">Lihat</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">
                        {{ $status === 'menunggu' ? 'Tidak ada hasil yang menunggu verifikasi.' : 'Tidak ada data untuk filter ini.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection