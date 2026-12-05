@extends('layouts.app')

@section('title', 'Rekomendasi Bonus')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Rekomendasi Bonus</h1>
            <p class="muted">Farmer yang skornya memenuhi aturan bonus. Ini saran, keputusan akhir ada pada Owner.</p>
        </div>
        <a href="{{ route('bonusrules.index') }}" class="btn-outline btn-inline">Atur aturan bonus</a>
    </div>

    <form method="GET" action="{{ route('recommendations.index') }}" class="search-form xwide">
        <select name="supervisor_id">
            <option value="">Semua supervisor</option>
            @foreach ($supervisors as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('supervisor_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    @if ($aturan->isEmpty())
        <p class="warn-note" style="margin-top: 0;">
            Belum ada aturan bonus yang aktif. Tambahkan di menu
            <a href="{{ route('bonusrules.index') }}" style="color: inherit; text-decoration: underline;">Aturan Bonus</a>.
        </p>
    @endif

    <div class="cards" style="margin-bottom: 1.25rem;">
        <div class="card">
            <p class="card-label">Farmer yang layak</p>
            <p class="card-value">{{ $layak->count() }}</p>
        </div>
        <div class="card">
            <p class="card-label">Perkiraan total bonus</p>
            <p class="card-value" style="font-size: 1.5rem;">Rp {{ number_format($totalBonus, 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Farmer</th>
                    <th>Supervisor</th>
                    <th>Skor</th>
                    <th>Tingkat bonus</th>
                    <th>Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($layak as $b)
                    <tr>
                        <td><span class="rank-badge {{ $b['peringkat'] <= 3 ? 'rank-' . $b['peringkat'] : '' }}">{{ $b['peringkat'] }}</span></td>
                        <td>{{ $b['farmer']->name }}</td>
                        <td>{{ $namaPengguna[$b['farmer']->supervisor_id] ?? '-' }}</td>
                        <td><span class="score-cell">{{ number_format($b['skor'], 2, ',', '.') }}</span></td>
                        <td><span class="badge badge-on">{{ $b['bonus']->name }}</span></td>
                        <td>{{ $b['bonus']->bonus_amount !== null ? 'Rp ' . number_format($b['bonus']->bonus_amount, 0, ',', '.') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada farmer yang memenuhi ambang bonus pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection