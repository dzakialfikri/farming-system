@forelse ($saldo as $s)
    <div class="saldo-item">
        <div class="saldo-top">
            <strong>{{ $s['game'] }}</strong>
            <span class="score-cell">{{ number_format($s['saldo'], 0, ',', '.') }}</span>
        </div>
        <span class="bar"><span class="bar-fill" style="--w: {{ $s['persen'] }}%"></span></span>
        <p class="small">Setoran {{ number_format($s['setoran'], 0, ',', '.') }} &middot; Terjual {{ number_format($s['terjual'], 0, ',', '.') }} ({{ $s['persen'] }}%)</p>
    </div>
@empty
    <p class="empty">Belum ada setoran gold.</p>
@endforelse

<a href="{{ $linkSemua }}" class="btn-outline btn-inline" style="margin-top: 0.9rem;">Buka penjualan</a>