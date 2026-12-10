@include('dashboard._quick', ['aksi' => $d['aksi']])

<div class="cards kpi-grid">
    @include('dashboard._kpi', ['ikon' => 'users', 'label' => 'Farmer aktif', 'nilai' => $d['kpi']['farmer_aktif']])
    @include('dashboard._kpi', ['ikon' => 'target', 'label' => 'Tugas aktif', 'nilai' => $d['kpi']['tugas_aktif']])
    @include('dashboard._kpi', ['ikon' => 'check-circle', 'label' => 'Terverifikasi bulan ini', 'nilai' => $d['kpi']['hasil_bulan']])
    @include('dashboard._kpi', ['ikon' => 'award', 'label' => 'Rata-rata skor bulan ini', 'nilai' => $d['kpi']['rata_skor'], 'desimal' => 1])
    @include('dashboard._kpi', ['ikon' => 'dollar-sign', 'label' => 'Penjualan belum dibayar', 'nilai' => $d['kpi']['piutang'], 'awalan' => 'Rp ', 'ket' => $d['kpi']['piutang_jumlah'] . ' transaksi'])
</div>

<div class="dash-grid">
    <section class="panel span-2">
        <div class="panel-head"><h3>Tren laporan hasil (14 hari)</h3></div>
        <div class="chart-box"><canvas data-chart="tren"></canvas></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h3>Perlu perhatian</h3></div>
        @include('dashboard._attention', ['perhatian' => $d['perhatian']])
    </section>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head"><h3>Papan peringkat</h3></div>
        @include('dashboard._leaders', ['peringkat' => $d['peringkat'], 'ruteRincian' => 'ranking.show', 'linkSemua' => route('ranking.index')])
    </section>
    <section class="panel span-2">
        <div class="panel-head"><h3>Setoran vs penjualan gold (14 hari)</h3></div>
        <div class="chart-box"><canvas data-chart="gold"></canvas></div>
    </section>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head"><h3>Saldo gold</h3></div>
        @include('dashboard._saldo', ['saldo' => $d['saldo'], 'linkSemua' => route('reports.sales')])
    </section>
    <section class="panel">
        <div class="panel-head"><h3>Aktivitas terbaru</h3></div>
        @include('dashboard._feed', ['feed' => $d['feed']])
    </section>
    <section class="panel">
        <div class="panel-head"><h3>Pengumuman</h3></div>
        @include('dashboard._announce', ['pengumuman' => $d['pengumuman'], 'linkSemua' => route('announcements.manage')])
    </section>
</div>