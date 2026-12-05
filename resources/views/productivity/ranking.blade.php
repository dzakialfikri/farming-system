@extends('layouts.app')

@section('title', 'Peringkat')

@section('content')
    @php
        $persen = fn ($nilai) => $nilai === null ? '-' : number_format($nilai, 1, ',', '.') . '%';
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Peringkat Produktivitas</h1>
            <p class="muted">Skor dihitung dari hasil <strong>terverifikasi</strong> pada penugasan yang dibagikan dalam periode.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('ranking.index') }}" class="search-form xwide">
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

    <div class="panel" style="margin-bottom: 1.25rem;">
        <h3>Rumus penilaian</h3>
        @if ($kriteria->isEmpty())
            <p class="warn-note" style="margin-top: 0;">
                Belum ada kriteria aktif, jadi skor belum bisa dihitung.
                Atur di menu <a href="{{ route('criteria.index') }}" style="color: inherit; text-decoration: underline;">Kriteria Penilaian</a>.
            </p>
        @else
            <ul class="task-meta">
                @foreach ($kriteria as $k)
                    <li>
                        <strong>{{ $k->name }}</strong> ({{ $metrik[$k->metric]['nama'] ?? '-' }}):
                        bobot <strong>{{ $k->weight }}%</strong>
                    </li>
                @endforeach
            </ul>
            <p class="small" style="margin-top: 0.6rem;">
                Skor = jumlah (nilai metrik &times; bobot) &divide; jumlah bobot metrik yang punya data.
                Metrik tanpa data dilewati.
            </p>
        @endif
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Farmer</th>
                    <th>Supervisor</th>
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
                        <td>{{ $namaPengguna[$b['farmer']->supervisor_id] ?? '-' }}</td>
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
                            <a href="{{ route('ranking.show', ['farmer' => $b['farmer']->id, 'dari' => $dari, 'sampai' => $sampai]) }}"
                               class="btn-outline btn-inline">Rincian</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty">Tidak ada farmer aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection