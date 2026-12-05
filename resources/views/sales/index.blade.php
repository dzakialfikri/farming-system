@extends('layouts.app')

@section('title', 'Penjualan Gold')

@section('content')
    @php
        $rupiah = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');
        $labelBayar = ['belum_dibayar' => 'Belum dibayar', 'lunas' => 'Lunas'];
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Penjualan Gold</h1>
            <p class="muted">Penjualan gold ke buyer. Saldo dihitung dari setoran yang Anda catat dikurangi penjualan.</p>
        </div>
        <a href="{{ route('sales.create') }}" class="btn-gold btn-inline">+ Catat Penjualan</a>
    </div>

    <h2 class="section-title" style="margin-top: 0;">Saldo gold</h2>
    <div class="cards">
        @forelse ($saldo as $idGame => $s)
            <div class="card">
                <p class="card-label">{{ $games[$idGame] ?? 'Game' }}</p>
                <p class="card-value">{{ number_format($s['saldo'], 0, ',', '.') }}</p>
                <p class="small">Setoran {{ number_format($s['setoran'], 0, ',', '.') }} &middot; Terjual {{ number_format($s['terjual'], 0, ',', '.') }}</p>
            </div>
        @empty
            <div class="card"><p class="empty">Belum ada setoran gold yang Anda catat.</p></div>
        @endforelse
    </div>

    <h2 class="section-title">Riwayat penjualan</h2>

    <form method="GET" action="{{ route('sales.index') }}" class="search-form xwide">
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
            <p class="card-label">Gold terjual (sesuai filter)</p>
            <p class="card-value">{{ number_format($totalGold, 0, ',', '.') }}</p>
        </div>
        <div class="card">
            <p class="card-label">Nilai penjualan</p>
            <p class="card-value" style="font-size: 1.5rem;">{{ $rupiah($totalNilai) }}</p>
        </div>
        <div class="card">
            <p class="card-label">Belum dibayar</p>
            <p class="card-value" style="font-size: 1.5rem;">{{ $rupiah($belumDibayar) }}</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pembeli</th>
                    <th>Game</th>
                    <th>Gold</th>
                    <th>Rate</th>
                    <th>Total</th>
                    <th>Status bayar</th>
                    <th>Bukti</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $s)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($s->sold_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $s->buyer_name }}@if ($s->notes)<br><span class="small">{{ $s->notes }}</span>@endif</td>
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
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('sales.edit', $s) }}" class="btn-outline btn-inline">Edit</a>
                                @if ($s->payment_status === 'belum_dibayar')
                                    <form method="POST" action="{{ route('sales.paid', $s) }}"
                                          onsubmit="return confirm('Tandai penjualan ke {{ $s->buyer_name }} sebagai lunas?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-gold btn-inline">Tandai lunas</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Belum ada penjualan pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection