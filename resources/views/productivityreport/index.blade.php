@extends('layouts.app')

@section('title', 'Laporan Produktivitas')

@section('content')
    @php
        $persen = fn ($n) => $n === null ? '-' : number_format($n, 1, ',', '.') . '%';
        $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $skor = fn ($n) => $n === null ? '-' : number_format($n, 2, ',', '.');

        $parameterEkspor = [
            'dari' => $dari,
            'sampai' => $sampai,
            'supervisor_id' => $supervisorId,
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Laporan Produktivitas</h1>
            <p class="muted">
                Periode {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} s.d. {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
                &middot; {{ $namaSupervisor ?? 'Semua supervisor' }}
            </p>
        </div>
        <div class="row-actions">
            <a href="{{ route('productivityreport.export', $parameterEkspor + ['format' => 'csv']) }}" class="btn-outline btn-inline">Unduh Excel (CSV)</a>
            <a href="{{ route('productivityreport.export', $parameterEkspor + ['format' => 'pdf']) }}" class="btn-gold btn-inline">Unduh PDF</a>
        </div>
    </div>

    <form method="GET" action="{{ route('productivityreport.index') }}" class="search-form xwide">
        <select name="supervisor_id">
            <option value="">Semua supervisor</option>
            @foreach ($supervisors as $id => $nama)
                <option value="{{ $id }}" @selected((string) $supervisorId === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="cards" style="margin-bottom: 1.25rem;">
        <div class="card">
            <p class="card-label">Farmer dinilai</p>
            <p class="card-value">{{ $ringkasan['farmer_dinilai'] }}</p>
            <p class="small">dari {{ $ringkasan['farmer_total'] }} farmer aktif</p>
        </div>
        <div class="card">
            <p class="card-label">Rata-rata skor</p>
            <p class="card-value" style="color: var(--gold);">{{ $skor($ringkasan['rata_skor']) }}</p>
        </div>
        <div class="card">
            <p class="card-label">Skor tertinggi</p>
            <p class="card-value" style="font-size: 1.6rem;">{{ $skor($ringkasan['skor_tertinggi']) }}</p>
        </div>
        <div class="card">
            <p class="card-label">Skor terendah</p>
            <p class="card-value" style="font-size: 1.6rem;">{{ $skor($ringkasan['skor_terendah']) }}</p>
        </div>
        <div class="card">
            <p class="card-label">Layak bonus</p>
            <p class="card-value">{{ $ringkasan['layak_bonus'] }}</p>
            <p class="small">Perkiraan {{ $rupiah($ringkasan['total_bonus']) }}</p>
        </div>
    </div>

    <h2 class="section-title">Hasil terverifikasi per material</h2>
    <div class="table-wrap" style="margin-bottom: 1.25rem;">
        <table class="table" style="min-width: 0;">
            <thead>
                <tr>
                    <th>Game</th>
                    <th>Material</th>
                    <th>Total terverifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($perMaterial as $idMaterial => $total)
                    @php $m = $materials[$idMaterial] ?? null; @endphp
                    <tr>
                        <td>{{ $m ? ($games[$m->game_id] ?? '-') : '-' }}</td>
                        <td>{{ $m?->name ?? '-' }}</td>
                        <td><strong>{{ number_format($total, 0, ',', '.') }}</strong> {{ $m?->unit }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada hasil terverifikasi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="section-title">Peringkat dan skor farmer</h2>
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
                    <th>Bonus</th>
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
                                <span class="score-cell">{{ $skor($b['skor']) }}</span>
                            @else
                                <span class="small">Belum ada data</span>
                            @endif
                        </td>
                        <td>
                            @if ($b['bonus'])
                                <span class="badge badge-on">{{ $b['bonus']->name }}</span>
                                @if ($b['bonus']->bonus_amount !== null)
                                    <br><span class="small">{{ $rupiah($b['bonus']->bonus_amount) }}</span>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('ranking.show', ['farmer' => $b['farmer']->id, 'dari' => $dari, 'sampai' => $sampai]) }}"
                               class="btn-outline btn-inline">Rincian</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="empty">Tidak ada farmer aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="small" style="margin-top: 0.75rem;">
        Skor dihitung dari hasil yang sudah <strong>terverifikasi</strong> pada penugasan yang dibagikan dalam periode.
        Rumus dan bobot diatur di menu Kriteria Penilaian.
    </p>
@endsection