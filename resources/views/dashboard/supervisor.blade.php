@include('dashboard._quick', ['aksi' => $d['aksi']])

<div class="cards kpi-grid">
    @include('dashboard._kpi', ['ikon' => 'users', 'label' => 'Farmer di tim', 'nilai' => $d['kpi']['farmer_tim']])
    @include('dashboard._kpi', ['ikon' => 'clipboard', 'label' => 'Penugasan berjalan', 'nilai' => $d['kpi']['berjalan']])
    @include('dashboard._kpi', ['ikon' => 'check-circle', 'label' => 'Menunggu verifikasi', 'nilai' => $d['kpi']['menunggu']])
    @include('dashboard._kpi', ['ikon' => 'award', 'label' => 'Rata-rata skor tim', 'nilai' => $d['kpi']['rata_skor'], 'desimal' => 1])
    @include('dashboard._kpi', ['ikon' => 'dollar-sign', 'label' => 'Penjualan belum dibayar', 'nilai' => $d['kpi']['piutang'], 'awalan' => 'Rp ', 'ket' => $d['kpi']['piutang_jumlah'] . ' transaksi'])
</div>

<div class="dash-grid">
    <section class="panel span-2">
        <div class="panel-head">
            <h3>Antrean verifikasi</h3>
            <a href="{{ route('verifications.index') }}" class="link-more">Lihat semua</a>
        </div>

        @forelse ($d['antrean'] as $q)
            <div class="queue-item {{ $q['lama'] ? 'late' : '' }}">
                @if ($q['bukti'])
                    <a href="{{ $q['url'] }}"><img src="{{ $q['bukti'] }}" alt="Bukti" class="thumb"></a>
                @endif
                <div class="queue-info">
                    <strong>{{ $q['farmer'] }}</strong>
                    <span class="small">{{ $q['tugas'] }}</span>
                </div>
                <div class="queue-num">{{ $q['jumlah'] }} {{ $q['unit'] }}</div>
                <span class="badge {{ $q['lama'] ? 'badge-off' : 'badge-wait' }}">{{ $q['menunggu'] }}</span>
                <a href="{{ $q['url'] }}" class="btn-gold btn-inline">Periksa</a>
            </div>
        @empty
            <p class="ok-note" style="margin-top: 0;">Tidak ada laporan yang menunggu. Antrean kosong.</p>
        @endforelse
    </section>
    <section class="panel">
        <div class="panel-head"><h3>Perlu perhatian</h3></div>
        @include('dashboard._attention', ['perhatian' => $d['perhatian']])
    </section>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head"><h3>Status tugas tim</h3></div>
        <div class="chart-box"><canvas data-chart="status"></canvas></div>
    </section>
    <section class="panel span-2">
        <div class="panel-head"><h3>Jam main tim (7 hari)</h3></div>
        <div class="chart-box"><canvas data-chart="jam"></canvas></div>
    </section>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head"><h3>Peringkat tim</h3></div>
        @include('dashboard._leaders', ['peringkat' => $d['peringkat'], 'ruteRincian' => 'teamscore.show', 'linkSemua' => route('teamscore.index')])
    </section>
    <section class="panel">
        <div class="panel-head"><h3>Saldo gold</h3></div>
        @include('dashboard._saldo', ['saldo' => $d['saldo'], 'linkSemua' => route('sales.index')])
    </section>
    <section class="panel">
        <div class="panel-head"><h3>Aktivitas terbaru</h3></div>
        @include('dashboard._feed', ['feed' => $d['feed']])
    </section>
</div>

<div class="dash-grid">
    <section class="panel span-3">
        <div class="panel-head"><h3>Pengumuman</h3></div>
        @include('dashboard._announce', ['pengumuman' => $d['pengumuman'], 'linkSemua' => route('announcements.manage')])
    </section>
</div>