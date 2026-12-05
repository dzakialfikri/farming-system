<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Produktivitas</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1c1c2b; }
        h1 { font-size: 16px; margin: 0 0 2px 0; color: #1c1c2b; }
        h2 { font-size: 11px; margin: 16px 0 6px 0; color: #7a5c14; }
        .meta { color: #555; margin: 0 0 10px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1e2150; color: #ffffff; text-align: left; padding: 5px 6px; font-size: 8px; }
        td { padding: 5px 6px; border-bottom: 1px solid #d5d7e6; vertical-align: top; }
        tr:nth-child(even) td { background: #f5f6fb; }
        .angka { text-align: right; }
        .ringkas td { border: 1px solid #d5d7e6; padding: 6px 8px; }
        .ringkas .label { background: #f5f6fb; width: 28%; }
        .skor { font-weight: bold; color: #7a5c14; }
        .kecil { color: #666; font-size: 8px; }
        .footer { margin-top: 14px; color: #666; font-size: 8px; }
    </style>
</head>
<body>
    @php
        $persen = fn ($n) => $n === null ? '-' : number_format($n, 1, ',', '.') . '%';
        $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $skor = fn ($n) => $n === null ? '-' : number_format($n, 2, ',', '.');
    @endphp

    <h1>Laporan Produktivitas Farmer</h1>
    <p class="meta">
        Periode {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} s.d. {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
        &nbsp;|&nbsp; {{ $namaSupervisor ?? 'Semua supervisor' }}
        &nbsp;|&nbsp; Dicetak {{ $dicetakPada->format('d/m/Y H:i') }} oleh {{ $dicetakOleh }}
    </p>

    <h2>Ringkasan</h2>
    <table class="ringkas">
        <tr>
            <td class="label">Farmer dinilai</td>
            <td>{{ $ringkasan['farmer_dinilai'] }} dari {{ $ringkasan['farmer_total'] }} farmer aktif</td>
            <td class="label">Layak bonus</td>
            <td>{{ $ringkasan['layak_bonus'] }} farmer (perkiraan {{ $rupiah($ringkasan['total_bonus']) }})</td>
        </tr>
        <tr>
            <td class="label">Rata-rata skor</td>
            <td>{{ $skor($ringkasan['rata_skor']) }}</td>
            <td class="label">Skor tertinggi / terendah</td>
            <td>{{ $skor($ringkasan['skor_tertinggi']) }} / {{ $skor($ringkasan['skor_terendah']) }}</td>
        </tr>
    </table>

    <h2>Hasil terverifikasi per material</h2>
    <table>
        <thead>
            <tr>
                <th>Game</th>
                <th>Material</th>
                <th class="angka">Total terverifikasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($perMaterial as $idMaterial => $total)
                @php $m = $materials[$idMaterial] ?? null; @endphp
                <tr>
                    <td>{{ $m ? ($games[$m->game_id] ?? '-') : '-' }}</td>
                    <td>{{ $m?->name ?? '-' }}</td>
                    <td class="angka">{{ number_format($total, 0, ',', '.') }} {{ $m?->unit }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada hasil terverifikasi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Peringkat dan skor farmer</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Farmer</th>
                <th>Supervisor</th>
                <th class="angka">Tugas</th>
                <th class="angka">Hasil</th>
                <th class="angka">Capaian target</th>
                <th class="angka">Tepat waktu</th>
                <th class="angka">Konsistensi</th>
                <th class="angka">Skor</th>
                <th>Bonus</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>
                    <td>{{ $b['peringkat'] ?? '-' }}</td>
                    <td>{{ $b['farmer']->name }}</td>
                    <td>{{ $namaPengguna[$b['farmer']->supervisor_id] ?? '-' }}</td>
                    <td class="angka">{{ $b['jumlah_penugasan'] }}</td>
                    <td class="angka">{{ $b['jumlah_hasil'] }}</td>
                    <td class="angka">{{ $persen($b['metrik']['pencapaian_target']) }}</td>
                    <td class="angka">{{ $persen($b['metrik']['ketepatan_waktu']) }}</td>
                    <td class="angka">{{ $persen($b['metrik']['konsistensi']) }}</td>
                    <td class="angka skor">{{ $skor($b['skor']) }}</td>
                    <td>
                        @if ($b['bonus'])
                            {{ $b['bonus']->name }}
                            @if ($b['bonus']->bonus_amount !== null)
                                <br><span class="kecil">{{ $rupiah($b['bonus']->bonus_amount) }}</span>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10">Tidak ada farmer aktif.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">
        Skor = jumlah (nilai metrik x bobot) / jumlah bobot metrik yang punya data. Hanya hasil berstatus terverifikasi
        yang dihitung, pada penugasan yang dibagikan dalam periode laporan.
    </p>
</body>
</html>