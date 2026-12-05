@extends('layouts.app')

@section('title', 'Riwayat Saya')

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
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Riwayat dan Produktivitas Saya</h1>
            <p class="muted">Skor Anda dihitung dari hasil yang sudah diverifikasi Supervisor.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('history.index') }}" class="search-form xwide">
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    @include('productivity._rincian')

    <h2 class="section-title">Laporan hasil terbaru</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Dikirim</th>
                    <th>Tugas</th>
                    <th>Hasil</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hasilTerbaru as $h)
                    @php
                        $p = $penugasanMap[$h->task_assignment_id] ?? null;
                        $t = $p ? ($tasks[$p->task_id] ?? null) : null;
                        $m = $materials[$h->material_id] ?? null;
                    @endphp
                    <tr>
                        <td>{{ $h->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $t?->title ?? '-' }}</td>
                        <td>{{ number_format($h->amount, 0, ',', '.') }} {{ $m?->unit }}</td>
                        <td><span class="badge {{ $kelasStatus[$h->status] ?? '' }}">{{ $labelStatus[$h->status] ?? $h->status }}</span></td>
                        <td class="small">
                            @if ($h->status === 'ditolak' && $h->reject_reason)
                                Alasan: {{ $h->reject_reason }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada laporan hasil.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection