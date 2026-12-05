@php
    $persen = fn ($n) => $n === null ? '-' : number_format($n, 1, ',', '.') . '%';
    $durasi = fn ($menit) => intdiv($menit, 60) . ' j ' . ($menit % 60) . ' m';

    $labelKetepatan = [
        'tepat' => 'Tepat waktu',
        'terlambat' => 'Terlambat',
        'berjalan' => 'Belum jatuh tempo',
        'tanpa_tenggat' => 'Tanpa tenggat',
    ];
    $kelasKetepatan = [
        'tepat' => 'badge-on',
        'terlambat' => 'badge-off',
        'berjalan' => 'badge-run',
        'tanpa_tenggat' => '',
    ];
@endphp

<div class="cards" style="margin-bottom: 1.25rem;">
    <div class="card">
        <p class="card-label">Skor akhir</p>
        @if ($skor['skor'] !== null)
            <p class="card-value" style="color: var(--gold);">{{ number_format($skor['skor'], 2, ',', '.') }}</p>
        @else
            <p class="small" style="margin-top: 0.6rem;">Belum ada data pada periode ini.</p>
        @endif
    </div>
    <div class="card">
        <p class="card-label">Pencapaian target</p>
        <p class="card-value" style="font-size: 1.6rem;">{{ $persen($skor['metrik']['pencapaian_target']) }}</p>
    </div>
    <div class="card">
        <p class="card-label">Ketepatan waktu</p>
        <p class="card-value" style="font-size: 1.6rem;">{{ $persen($skor['metrik']['ketepatan_waktu']) }}</p>
    </div>
    <div class="card">
        <p class="card-label">Konsistensi</p>
        <p class="card-value" style="font-size: 1.6rem;">{{ $persen($skor['metrik']['konsistensi']) }}</p>
        <p class="small">{{ $rincian['hari_aktif'] }} dari {{ $rincian['hari_periode'] }} hari aktif</p>
    </div>
    <div class="card">
        <p class="card-label">Total durasi main</p>
        <p class="card-value" style="font-size: 1.6rem;">{{ $durasi($rincian['menit_main']) }}</p>
    </div>
</div>

<div class="panel" style="margin-bottom: 1.25rem;">
    <h3>Cara skor dihitung</h3>
    @if ($kriteria->isEmpty())
        <p class="warn-note" style="margin-top: 0;">Belum ada kriteria penilaian aktif, jadi skor belum bisa dihitung.</p>
    @else
        <ul class="task-meta">
            @foreach ($kriteria as $k)
                <li><strong>{{ $k->name }}</strong>: {{ $metrik[$k->metric]['deskripsi'] ?? '' }} (bobot <strong>{{ $k->weight }}%</strong>)</li>
            @endforeach
        </ul>
        <p class="small" style="margin-top: 0.6rem;">
            Skor = jumlah (nilai metrik &times; bobot) &divide; jumlah bobot metrik yang punya data.
            Hanya hasil yang sudah <strong>terverifikasi</strong> yang dihitung.
        </p>
    @endif
</div>

<h2 class="section-title">Rincian per tugas</h2>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Tugas</th>
                <th>Target</th>
                <th>Terverifikasi</th>
                <th>Pencapaian</th>
                <th>Tenggat</th>
                <th>Selesai</th>
                <th>Ketepatan</th>
                <th>Laporan lain</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rincian['baris'] as $r)
                @php $t = $r['task']; $a = $r['assignment']; @endphp
                <tr>
                    <td>{{ $t?->title ?? '-' }}</td>
                    <td>{{ $t ? number_format($t->target_amount, 0, ',', '.') : '-' }} {{ $r['satuan'] }}</td>
                    <td>{{ number_format($r['terverifikasi'], 0, ',', '.') }} {{ $r['satuan'] }}</td>
                    <td><strong>{{ $persen($r['persen']) }}</strong></td>
                    <td>{{ $t && $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $a->finished_at ? \Carbon\Carbon::parse($a->finished_at)->format('d/m/Y H:i') : '-' }}</td>
                    <td><span class="badge {{ $kelasKetepatan[$r['ketepatan']] ?? '' }}">{{ $labelKetepatan[$r['ketepatan']] ?? '-' }}</span></td>
                    <td class="small">
                        @if ($r['menunggu'] > 0) {{ $r['menunggu'] }} menunggu @endif
                        @if ($r['ditolak'] > 0) &middot; {{ $r['ditolak'] }} ditolak @endif
                        @if ($r['menunggu'] === 0 && $r['ditolak'] === 0) - @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Tidak ada penugasan yang dibagikan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>