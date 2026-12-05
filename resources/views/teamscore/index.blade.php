@extends('layouts.app')

@section('title', 'Produktivitas Farmer')

@section('content')
    @php
        $persen = fn ($nilai) => $nilai === null ? '-' : number_format($nilai, 1, ',', '.') . '%';
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Produktivitas Farmer</h1>
            <p class="muted">Skor dan peringkat farmer di tim Anda, dari hasil yang sudah <strong>terverifikasi</strong>.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('teamscore.index') }}" class="search-form xwide">
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="panel" style="margin-bottom: 1.25rem;">
        <h3>Rumus penilaian</h3>
        @if ($kriteria->isEmpty())
            <p class="warn-note" style="margin-top: 0;">Belum ada kriteria penilaian aktif. Minta Owner mengaturnya.</p>
        @else
            <ul class="task-meta">
                @foreach ($kriteria as $k)
                    <li><strong>{{ $k->name }}</strong> ({{ $metrik[$k->metric]['nama'] ?? '-' }}): bobot <strong>{{ $k->weight }}%</strong></li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Farmer</th>
                    <th>Penugasan</th>
                    <th>Hasil terverifikasi</th>
                    <th>Pencapaian target</th>
                    <th>Ketepatan waktu</th>
                    <th>Konsistensi</th>
                    <th>Skor</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($baris as $b)
                    <tr>
                        <td>
                            @if ($b['peringkat'])
                                <span class="rank-badge {{ $b['peringkat'] <= 3 ? 'rank-' . $b['peringkat'] : '' }}">{{ $b['peringkat'] }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $b['farmer']->name }}</td>
                        <td>{{ $b['jumlah_penugasan'] }}</td>
                        <td>{{ $b['jumlah_hasil'] }}</td>
                        <td>{{ $persen($b['metrik']['pencapaian_target']) }}</td>
                        <td>{{ $persen($b['metrik']['ketepatan_waktu']) }}</td>
                        <td>{{ $persen($b['metrik']['konsistensi']) }}</td>
                        <td>
                            @if ($b['skor'] !== null)
                                <span class="score-cell">{{ number_format($b['skor'], 2, ',', '.') }}</span>
                            @else
                                <span class="small">Belum ada data</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('teamscore.show', ['farmer' => $b['farmer']->id, 'dari' => $dari, 'sampai' => $sampai]) }}"
                               class="btn-outline btn-inline">Rincian</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Belum ada farmer aktif di tim Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection