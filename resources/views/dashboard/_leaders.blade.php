@forelse ($peringkat as $b)
    <a class="leader" href="{{ route($ruteRincian, ['farmer' => $b['farmer']->id]) }}">
        <span class="rank-badge {{ $b['peringkat'] <= 3 ? 'rank-' . $b['peringkat'] : '' }}">{{ $b['peringkat'] }}</span>
        <span class="leader-name">
            {{ $b['farmer']->name }}
            <span class="bar"><span class="bar-fill" style="--w: {{ min(100, $b['skor']) }}%"></span></span>
        </span>
        <span class="score-cell">{{ number_format($b['skor'], 1, ',', '.') }}</span>
    </a>
@empty
    <p class="empty">Belum ada skor bulan ini. Skor muncul setelah ada hasil terverifikasi.</p>
@endforelse

<a href="{{ $linkSemua }}" class="btn-outline btn-inline" style="margin-top: 0.9rem;">Lihat peringkat lengkap</a>