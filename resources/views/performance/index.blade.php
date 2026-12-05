@extends('layouts.app')

@section('title', 'Performa Supervisor')

@section('content')
    @php
        $rupiah = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');
        $angka = fn ($n) => number_format($n, 0, ',', '.');
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Performa Supervisor</h1>
            <p class="muted">Perbandingan kinerja Supervisor pada periode yang dipilih.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('performance.index') }}" class="search-form xwide">
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="table-wrap">
        <table class="table" style="min-width: 1100px;">
            <thead>
                <tr>
                    <th>Supervisor</th>
                    <th>Farmer aktif</th>
                    <th>Rata-rata skor tim</th>
                    <th>Menunggu verifikasi</th>
                    <th>Diputuskan</th>
                    <th>Rata-rata waktu verifikasi</th>
                    <th>Setoran (gold)</th>
                    <th>Terjual (gold)</th>
                    <th>% terjual</th>
                    <th>Nilai penjualan</th>
                    <th>Belum dibayar</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($baris as $b)
                    <tr>
                        <td><strong>{{ $b['supervisor']->name }}</strong></td>
                        <td>{{ $b['jumlah_farmer'] }}</td>
                        <td>
                            @if ($b['rata_skor'] !== null)
                                <span class="score-cell">{{ number_format($b['rata_skor'], 2, ',', '.') }}</span>
                                <span class="small">({{ $b['farmer_berskor'] }} farmer)</span>
                            @else
                                <span class="small">Belum ada data</span>
                            @endif
                        </td>
                        <td>{{ $b['menunggu'] }}</td>
                        <td>{{ $b['diputuskan'] }}</td>
                        <td>{{ $b['rata_jam'] !== null ? number_format($b['rata_jam'], 1, ',', '.') . ' jam' : '-' }}</td>
                        <td>{{ $angka($b['setoran']) }}</td>
                        <td>{{ $angka($b['terjual']) }}</td>
                        <td>{{ $b['persen_terjual'] !== null ? number_format($b['persen_terjual'], 1, ',', '.') . '%' : '-' }}</td>
                        <td>{{ $rupiah($b['nilai']) }}</td>
                        <td>{{ $rupiah($b['piutang']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="empty">Belum ada Supervisor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel" style="margin-top: 1.25rem;">
        <h3>Cara membaca</h3>
        <ul class="task-meta">
            <li><strong>Rata-rata skor tim</strong>: rata-rata skor farmer aktif di tim itu yang sudah punya data.</li>
            <li><strong>Menunggu verifikasi</strong>: antrean laporan tim saat ini. Angka besar berarti verifikasi tertunda.</li>
            <li><strong>Waktu verifikasi</strong>: rata-rata dari laporan pertama dikirim sampai diputuskan (termasuk waktu perbaikan setelah penolakan).</li>
            <li><strong>% terjual</strong>: gold terjual dibagi setoran pada periode yang sama (semua game dijumlahkan).</li>
            <li><strong>Belum dibayar</strong>: seluruh penjualan Supervisor itu yang belum lunas, tidak terbatas pada periode.</li>
        </ul>
    </div>
@endsection