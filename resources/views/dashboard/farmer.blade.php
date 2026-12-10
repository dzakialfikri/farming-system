@php
    $skor = $d['skor']['skor'];
    $offset = $skor === null ? 326.7 : round(326.7 * (1 - min(100, $skor) / 100), 1);
    $persen = fn ($n) => $n === null ? '-' : number_format($n, 1, ',', '.') . '%';
    $labelStatus = ['belum_dikerjakan' => 'Belum dikerjakan', 'sedang_dikerjakan' => 'Sedang dikerjakan'];
    $kelasStatus = ['belum_dikerjakan' => 'badge-wait', 'sedang_dikerjakan' => 'badge-run'];
    $labelHasil = ['menunggu' => 'Menunggu verifikasi', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak'];
    $kelasHasil = ['menunggu' => 'badge-wait', 'terverifikasi' => 'badge-on', 'ditolak' => 'badge-off'];
@endphp

<section class="panel farmer-hero">
    <div class="gauge-wrap">
        <svg class="gauge" viewBox="0 0 120 120" aria-hidden="true">
            <defs>
                <linearGradient id="gaugeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#8b5cf6"/>
                    <stop offset="100%" stop-color="#22d3ee"/>
                </linearGradient>
            </defs>
            <circle class="gauge-bg" cx="60" cy="60" r="52"/>
            <circle class="gauge-fill" cx="60" cy="60" r="52" style="--off: {{ $offset }}"/>
        </svg>
        <div class="gauge-text">
            @if ($skor !== null)
                <strong data-count="{{ $skor }}" data-decimals="1">{{ number_format($skor, 1, ',', '.') }}</strong>
            @else
                <strong>-</strong>
            @endif
            <span>skor bulan ini</span>
        </div>
    </div>

    <div class="hero-stats">
        <div class="hero-stat">
            <p class="card-label">Pencapaian target</p>
            <p class="big">{{ $persen($d['skor']['metrik']['pencapaian_target']) }}</p>
        </div>
        <div class="hero-stat">
            <p class="card-label">Ketepatan waktu</p>
            <p class="big">{{ $persen($d['skor']['metrik']['ketepatan_waktu']) }}</p>
        </div>
        <div class="hero-stat">
            <p class="card-label">Konsistensi</p>
            <p class="big">{{ $persen($d['skor']['metrik']['konsistensi']) }}</p>
        </div>
    </div>
</section>

@include('dashboard._quick', ['aksi' => $d['aksi']])

<div class="cards kpi-grid">
    @include('dashboard._kpi', ['ikon' => 'target', 'label' => 'Tugas saya', 'nilai' => $d['kpi']['tugas']])
    @include('dashboard._kpi', ['ikon' => 'play', 'label' => 'Sedang dikerjakan', 'nilai' => $d['kpi']['sedang']])
    @include('dashboard._kpi', ['ikon' => 'clock', 'label' => 'Hasil menunggu verifikasi', 'nilai' => $d['kpi']['menunggu']])
    @include('dashboard._kpi', ['ikon' => 'activity', 'label' => 'Jam main bulan ini', 'nilai' => $d['kpi']['jam_main'], 'desimal' => 1])
    @include('dashboard._kpi', ['ikon' => 'trending-up', 'label' => 'Hari aktif bulan ini', 'nilai' => $d['kpi']['hari_aktif'], 'ket' => 'dari ' . $d['kpi']['hari_periode'] . ' hari'])
</div>

<div class="dash-grid">
    <section class="panel span-2">
        <div class="panel-head">
            <h3>Tugas berjalan</h3>
            <a href="{{ route('mytasks.index') }}" class="link-more">Lihat semua</a>
        </div>

        @forelse ($d['tugas'] as $t)
            <article class="run-item">
                <div class="run-head">
                    <strong>{{ $t['judul'] }}</strong>
                    <span class="badge {{ $kelasStatus[$t['status']] ?? '' }}">{{ $labelStatus[$t['status']] ?? $t['status'] }}</span>
                </div>

                <span class="bar"><span class="bar-fill" style="--w: {{ $t['persen'] }}%"></span></span>
                <p class="small">
                    {{ number_format($t['terverifikasi'], 0, ',', '.') }} / {{ number_format($t['target'], 0, ',', '.') }} {{ $t['unit'] }}
                    ({{ $t['persen'] }}%)
                    @if ($t['menunggu'] > 0) &middot; {{ $t['menunggu'] }} laporan menunggu @endif
                    @if ($t['tenggat'])
                        &middot; tenggat <span class="{{ $t['terlambat'] ? 'late-text' : '' }}">{{ $t['tenggat'] }}{{ $t['terlambat'] ? ' (lewat)' : '' }}</span>
                    @endif
                </p>

                <div class="run-actions">
                    @if ($t['status'] === 'belum_dikerjakan')
                        <form method="POST" action="{{ $t['url_status'] }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="sedang_dikerjakan">
                            <button type="submit" class="btn-gold btn-inline">Mulai kerjakan</button>
                        </form>
                    @else
                        <a href="{{ $t['url_aktivitas'] }}" class="btn-outline btn-inline">Catat aktivitas</a>
                        <a href="{{ $t['url_lapor'] }}" class="btn-gold btn-inline">Lapor hasil</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="empty">Tidak ada tugas berjalan. Tugas baru muncul setelah dibagikan Supervisor.</p>
        @endforelse
    </section>

    <section class="panel">
        <div class="panel-head"><h3>Perlu perhatian</h3></div>
        @include('dashboard._attention', ['perhatian' => $d['perhatian']])
    </section>
</div>

<div class="dash-grid">
    <section class="panel span-2">
        <div class="panel-head"><h3>Jam main saya (14 hari)</h3></div>
        <div class="chart-box"><canvas data-chart="jam"></canvas></div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h3>Laporan terbaru</h3>
            <a href="{{ route('results.index') }}" class="link-more">Lihat semua</a>
        </div>

        @forelse ($d['hasil_terbaru'] as $h)
            <div class="recent-item">
                <div>
                    <p><strong>{{ $h['jumlah'] }} {{ $h['unit'] }}</strong></p>
                    <p class="small">{{ $h['tugas'] }} &middot; {{ $h['waktu'] }}</p>
                    @if ($h['status'] === 'ditolak' && $h['alasan'])
                        <p class="reject-note">Alasan: {{ $h['alasan'] }}</p>
                    @endif
                </div>
                <span class="badge {{ $kelasHasil[$h['status']] ?? '' }}">{{ $labelHasil[$h['status']] ?? $h['status'] }}</span>
            </div>
        @empty
            <p class="empty">Belum ada laporan hasil.</p>
        @endforelse
    </section>
</div>

<div class="dash-grid">
    <section class="panel span-3">
        <div class="panel-head"><h3>Pengumuman</h3></div>
        @include('dashboard._announce', ['pengumuman' => $d['pengumuman'], 'linkSemua' => route('announcements.index')])
    </section>
</div>