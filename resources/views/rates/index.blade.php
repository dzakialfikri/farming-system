@extends('layouts.app')

@section('title', 'Rate Gold')

@section('content')
    @php
        $rupiah = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Rate Gold</h1>
            <p class="muted">Harga gold untuk penjualan. Perubahan rate dicatat sebagai riwayat.</p>
        </div>
        <a href="{{ route('rates.create') }}" class="btn-gold btn-inline">+ Rate Baru</a>
    </div>

    <h2 class="section-title" style="margin-top: 0;">Rate saat ini</h2>

    <div class="cards">
        @forelse ($games->where('is_active', true) as $g)
            @php $r = $saatIni[$g->id] ?? null; @endphp
            <div class="card">
                <p class="card-label">{{ $g->name }}</p>
                @if ($r)
                    <p class="card-value" style="font-size: 1.5rem;">{{ $rupiah($r->price) }}</p>
                    <p class="small">per {{ number_format($r->unit_gold, 0, ',', '.') }} gold &middot; berlaku sejak {{ \Carbon\Carbon::parse($r->effective_date)->format('d/m/Y') }}</p>
                @else
                    <p class="small" style="margin-top: 0.5rem;">Belum ada rate yang berlaku.</p>
                @endif
            </div>
        @empty
            <div class="card"><p class="empty">Belum ada game aktif.</p></div>
        @endforelse
    </div>

    <h2 class="section-title">Riwayat rate</h2>

    <form method="GET" action="{{ route('rates.index') }}" class="search-form">
        <select name="game_id">
            <option value="">Semua game</option>
            @foreach ($games as $g)
                <option value="{{ $g->id }}" @selected((string) request('game_id') === (string) $g->id)>{{ $g->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Berlaku sejak</th>
                    <th>Game</th>
                    <th>Rate</th>
                    <th>Per 1 gold</th>
                    <th>Status</th>
                    <th>Dicatat oleh</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rates as $r)
                    @php
                        $aktifSekarang = isset($saatIni[$r->game_id]) && $saatIni[$r->game_id]?->id === $r->id;
                        $terjadwal = $r->effective_date > $hariIni;
                    @endphp
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($r->effective_date)->format('d/m/Y') }}</td>
                        <td>{{ $gamesMap[$r->game_id] ?? '-' }}</td>
                        <td>{{ $rupiah($r->price) }} / {{ number_format($r->unit_gold, 0, ',', '.') }} gold</td>
                        <td>{{ $rupiah($r->price / $r->unit_gold) }}</td>
                        <td>
                            @if ($aktifSekarang)
                                <span class="badge badge-on">Berlaku</span>
                            @elseif ($terjadwal)
                                <span class="badge badge-wait">Terjadwal</span>
                            @else
                                <span class="badge">Riwayat</span>
                            @endif
                        </td>
                        <td>{{ $pencatat[$r->created_by] ?? '-' }}</td>
                        <td>{{ $r->note ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada rate yang dicatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection