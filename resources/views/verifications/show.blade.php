@extends('layouts.app')

@section('title', 'Periksa Hasil')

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
        $perJam = $result->duration_minutes > 0 ? round($result->amount / ($result->duration_minutes / 60)) : 0;
        $selisih = abs($result->duration_minutes - $menitCatatan);
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Periksa Hasil</h1>
            <p class="muted">Cocokkan angka laporan dengan screenshot bukti.</p>
        </div>
        <a href="{{ route('verifications.index') }}" class="btn-outline btn-inline">&larr; Kembali</a>
    </div>

    <div class="detail-grid">
        <div>
            <div class="panel">
                <h3>Bukti screenshot</h3>
                @if ($result->proof_path)
                    <a href="{{ route('results.proof', $result) }}" target="_blank">
                        <img src="{{ route('results.proof', $result) }}" alt="Bukti hasil farming" class="proof-img">
                    </a>
                    <p class="small" style="margin-top: 0.6rem;">Klik gambar untuk membuka ukuran penuh.</p>
                @else
                    <p class="empty">Tidak ada bukti.</p>
                @endif
            </div>
        </div>

        <div>
            <div class="panel">
                <h3>Data laporan</h3>
                <dl class="detail-list">
                    <dt>Farmer</dt><dd>{{ $farmer?->name ?? '-' }}</dd>
                    <dt>Tugas</dt><dd>{{ $task?->title ?? '-' }}</dd>
                    <dt>Game</dt><dd>{{ $game?->name ?? '-' }}</dd>
                    <dt>Karakter</dt><dd>{{ $karakter?->name ?? '-' }}</dd>
                    <dt>Target tugas</dt>
                    <dd>{{ $task ? number_format($task->target_amount, 0, ',', '.') : '-' }} {{ $material?->unit }}</dd>
                    <dt>Hasil dilaporkan</dt>
                    <dd><strong>{{ number_format($result->amount, 0, ',', '.') }} {{ $material?->unit }}</strong>
                        @if ($material) ({{ $material->name }}) @endif</dd>
                    <dt>Durasi main</dt><dd>{{ $durasi($result->duration_minutes) }}</dd>
                    <dt>Per jam</dt><dd>{{ number_format($perJam, 0, ',', '.') }} {{ $material?->unit }}</dd>
                    <dt>Dikirim</dt><dd>{{ $result->created_at->format('d/m/Y H:i') }}</dd>
                    <dt>Catatan farmer</dt><dd>{{ $result->notes ?: '-' }}</dd>
                    <dt>Status</dt>
                    <dd><span class="badge {{ $kelasStatus[$result->status] ?? '' }}">{{ $labelStatus[$result->status] ?? $result->status }}</span></dd>
                </dl>
            </div>

            <div class="panel">
                <h3>Catatan aktivitas farmer</h3>
                @if ($logs->isEmpty())
                    <p class="small">Farmer belum mencatat aktivitas untuk tugas ini.</p>
                    <p class="warn-note">Tidak ada catatan aktivitas sebagai pembanding durasi.</p>
                @else
                    <div class="table-wrap">
                        <table class="table" style="min-width: 0;">
                            <thead>
                                <tr><th>Mulai</th><th>Selesai</th><th>Lokasi</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $l)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($l->started_at)->format('d/m H:i') }}</td>
                                        <td>{{ $l->ended_at ? \Carbon\Carbon::parse($l->ended_at)->format('d/m H:i') : 'berjalan' }}</td>
                                        <td>{{ $l->location ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="small" style="margin-top: 0.7rem;">
                        Total durasi tercatat: <strong>{{ $durasi($menitCatatan) }}</strong>
                        &middot; Dilaporkan: <strong>{{ $durasi($result->duration_minutes) }}</strong>
                    </p>

                    @if ($selisih > 15)
                        <p class="warn-note">Durasi yang dilaporkan berbeda {{ $durasi($selisih) }} dari catatan aktivitas. Periksa kembali sebelum menyetujui.</p>
                    @else
                        <p class="ok-note">Durasi laporan sesuai dengan catatan aktivitas.</p>
                    @endif
                @endif
            </div>

            <div class="panel">
                <h3>Keputusan</h3>

                @if ($result->status === 'menunggu')
                    <div class="decision-box">
                        <form method="POST" action="{{ route('verifications.approve', $result) }}"
                              onsubmit="return confirm('Setujui hasil farming ini?')">
                            @csrf
                            <button type="submit" class="btn-gold">Setujui</button>
                        </form>
                    </div>

                    <div class="decision-box">
                        <form method="POST" action="{{ route('verifications.reject', $result) }}">
                            @csrf
                            <label for="reject_reason">Alasan penolakan</label>
                            <textarea id="reject_reason" name="reject_reason" rows="3"
                                      placeholder="mis. Angka di screenshot tidak sesuai dengan laporan">{{ old('reject_reason') }}</textarea>
                            @error('reject_reason') <p class="field-error">{{ $message }}</p> @enderror
                            <button type="submit" class="btn-outline danger">Tolak</button>
                        </form>
                    </div>
                @else
                    <dl class="detail-list">
                        <dt>Diputuskan oleh</dt><dd>{{ $verifikator?->name ?? '-' }}</dd>
                        <dt>Waktu</dt>
                        <dd>{{ $result->verified_at ? \Carbon\Carbon::parse($result->verified_at)->format('d/m/Y H:i') : '-' }}</dd>
                        @if ($result->status === 'ditolak')
                            <dt>Alasan</dt><dd>{{ $result->reject_reason ?: '-' }}</dd>
                        @endif
                    </dl>
                @endif
            </div>
        </div>
    </div>
@endsection