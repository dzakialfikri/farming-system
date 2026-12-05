@extends('layouts.app')

@section('title', 'Laporan Penjualan Gold')

@section('content')
    @php
        $rupiah = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');
        $labelBayar = ['belum_dibayar' => 'Belum dibayar', 'lunas' => 'Lunas'];
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Laporan Penjualan Gold</h1>
            <p class="muted">
                {{ $adalahOwner ? 'Seluruh penjualan gold. Hanya terlihat oleh Owner dan Supervisor.' : 'Penjualan gold Anda. Hanya terlihat oleh Owner dan Supervisor.' }}
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.sales') }}" class="search-form xwide">
        @if ($adalahOwner)
            <select name="sold_by">
                <option value="">Semua supervisor</option>
                @foreach ($penjual as $id => $nama)
                    <option value="{{ $id }}" @selected((string) request('sold_by') === (string) $id)>{{ $nama }}</option>
                @endforeach
            </select>
        @endif
        <select name="game_id">
            <option value="">Semua game</option>
            @foreach ($games as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('game_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="">Semua status bayar</option>
            @foreach ($labelBayar as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="cards" style="margin-bottom: 1.25rem;">
        <div class="card">
            <p class="card-label">Transaksi</p>
            <p class="card-value">{{ $jumlahTransaksi }}</p>
        </div>
        <div class="card">
            <p class="card-label">Gold terjual</p>
            <p class="card-value">{{ number_format($totalGold, 0, ',', '.') }}</p>
        </div>
        <div class="card">
            <p class="card-label">Nilai penjualan</p>
            <p class="card-value" style="font-size: 1.5rem;">{{ $rupiah($totalNilai) }}</p>
        </div>
        <div class="card">
            <p class="card-label">Sudah lunas</p>
            <p class="card-value" style="font-size: 1.5rem;">{{ $rupiah($totalLunas) }}</p>
        </div>
        <div class="card">
            <p class="card-label">Belum dibayar</p>
            <p class="card-value" style="font-size: 1.5rem;">{{ $rupiah($totalBelum) }}</p>
        </div>
    </div>

    <h2 class="section-title">Ringkasan per game</h2>
    <div class="table-wrap">
        <table class="table" style="min-width: 0;">
            <thead>
                <tr>
                    <th>Game</th>
                    <th>Transaksi</th>
                    <th>Gold terjual</th>
                    <th>Nilai penjualan</th>
                    <th>Saldo gold saat ini</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($perGame as $p)
                    <tr>
                        <td>{{ $games[$p->game_id] ?? '-' }}</td>
                        <td>{{ $p->jumlah }}</td>
                        <td>{{ number_format($p->gold, 0, ',', '.') }}</td>
                        <td>{{ $rupiah($p->nilai) }}</td>
                        <td>{{ number_format($saldo[$p->game_id]['saldo'] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada penjualan pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="section-title">Rincian transaksi</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    @if ($adalahOwner)
                        <th>Penjual</th>
                    @endif
                    <th>Pembeli</th>
                    <th>Game</th>
                    <th>Gold</th>
                    <th>Rate</th>
                    <th>Total</th>
                    <th>Status bayar</th>
                    <th>Bukti</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $s)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($s->sold_at)->format('d/m/Y H:i') }}</td>
                        @if ($adalahOwner)
                            <td>{{ $semuaUser[$s->sold_by] ?? '-' }}</td>
                        @endif
                        <td>{{ $s->buyer_name }}</td>
                        <td>{{ $games[$s->game_id] ?? '-' }}</td>
                        <td>{{ number_format($s->gold_amount, 0, ',', '.') }}</td>
                        <td>{{ $rupiah($s->price) }} / {{ number_format($s->unit_gold, 0, ',', '.') }}</td>
                        <td><strong>{{ $rupiah($s->total_price) }}</strong></td>
                        <td>
                            <span class="badge {{ $s->payment_status === 'lunas' ? 'badge-on' : 'badge-wait' }}">
                                {{ $labelBayar[$s->payment_status] ?? $s->payment_status }}
                            </span>
                        </td>
                        <td>
                            @if ($s->proof_path)
                                <a href="{{ route('sales.proof', $s) }}" target="_blank">
                                    <img src="{{ route('sales.proof', $s) }}" alt="Bukti" class="thumb">
                                </a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $adalahOwner ? 9 : 8 }}" class="empty">Belum ada penjualan pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($jumlahTransaksi > 200)
        <p class="small" style="margin-top: 0.6rem;">Menampilkan 200 transaksi terbaru. Persempit tanggal untuk melihat yang lain.</p>
    @endif
@endsection