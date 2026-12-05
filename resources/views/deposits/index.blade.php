@extends('layouts.app')

@section('title', 'Setoran Gold')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Setoran Gold</h1>
            <p class="muted">Catatan gold yang disetor farmer di tim Anda ke guild bank.</p>
        </div>
        <a href="{{ route('deposits.create') }}" class="btn-gold btn-inline">+ Catat Setoran</a>
    </div>

    <form method="GET" action="{{ route('deposits.index') }}" class="search-form xwide">
        <select name="farmer_id">
            <option value="">Semua farmer</option>
            @foreach ($farmers as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('farmer_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <select name="game_id">
            <option value="">Semua game</option>
            @foreach ($games as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('game_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="cards" style="margin-bottom: 1.25rem;">
        <div class="card">
            <p class="card-label">Total setoran (sesuai filter)</p>
            <p class="card-value">{{ number_format($total, 0, ',', '.') }}</p>
            <p class="small">{{ $jumlahCatatan }} catatan</p>
        </div>
        @foreach ($perGame as $idGame => $jumlah)
            <div class="card">
                <p class="card-label">{{ $games[$idGame] ?? 'Game' }}</p>
                <p class="card-value">{{ number_format($jumlah, 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Farmer</th>
                    <th>Karakter</th>
                    <th>Game</th>
                    <th>Jumlah gold</th>
                    <th>Bukti</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($deposits as $d)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($d->deposit_date)->format('d/m/Y') }}</td>
                        <td>{{ $farmers[$d->farmer_id] ?? '-' }}</td>
                        <td>{{ $characters[$d->character_id] ?? '-' }}</td>
                        <td>{{ $games[$d->game_id] ?? '-' }}</td>
                        <td><strong>{{ number_format($d->gold_amount, 0, ',', '.') }}</strong></td>
                        <td>
                            @if ($d->proof_path)
                                <a href="{{ route('deposits.proof', $d) }}" target="_blank">
                                    <img src="{{ route('deposits.proof', $d) }}" alt="Bukti" class="thumb">
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $d->notes ?: '-' }}</td>
                        <td><a href="{{ route('deposits.edit', $d) }}" class="btn-outline btn-inline">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada setoran pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($jumlahCatatan > 200)
        <p class="small" style="margin-top: 0.6rem;">Menampilkan 200 catatan terbaru. Persempit tanggal untuk melihat yang lain.</p>
    @endif
@endsection