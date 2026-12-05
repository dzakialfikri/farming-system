<?php

namespace App\Http\Controllers;

use App\Models\BonusRule;
use App\Models\FarmingResult;
use App\Models\Game;
use App\Models\Material;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Support\ProductivityScore;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProductivityReportController extends Controller
{
    public function index(Request $request)
    {
        return view('productivityreport.index', $this->susun($request));
    }

    public function export(Request $request)
    {
        $format = $request->query('format', 'csv');
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $data = $this->susun($request);
        $nama = 'laporan-produktivitas-' . $data['dari'] . '_sd_' . $data['sampai'];

        if ($format === 'pdf') {
            return Pdf::loadView('productivityreport.pdf', $data + [
                    'dicetakOleh' => auth()->user()->name,
                    'dicetakPada' => now(),
                ])
                ->setPaper('a4', 'landscape')
                ->download($nama . '.pdf');
        }

        return response()->streamDownload(function () use ($data) {
            $keluaran = fopen('php://output', 'w');

            // BOM supaya Excel membaca huruf (UTF-8) dengan benar
            fwrite($keluaran, "\xEF\xBB\xBF");

            $tulis = fn (array $baris) => fputcsv($keluaran, $baris, ';', '"', '');
            $angka = fn ($n) => $n === null ? '' : number_format($n, 2, ',', '');

            $tulis(['Laporan Produktivitas Farmer']);
            $tulis(['Periode', $data['dari'] . ' s.d. ' . $data['sampai']]);
            $tulis(['Supervisor', $data['namaSupervisor'] ?? 'Semua supervisor']);
            $tulis(['Dibuat', now()->format('d/m/Y H:i')]);
            $tulis([]);

            $tulis([
                'Peringkat', 'Farmer', 'Supervisor', 'Penugasan', 'Hasil terverifikasi',
                'Pencapaian target (%)', 'Ketepatan waktu (%)', 'Konsistensi (%)',
                'Skor', 'Tingkat bonus', 'Nominal bonus (Rp)',
            ]);

            foreach ($data['baris'] as $b) {
                $tulis([
                    $b['peringkat'] ?? '',
                    $b['farmer']->name,
                    $data['namaPengguna'][$b['farmer']->supervisor_id] ?? '',
                    $b['jumlah_penugasan'],
                    $b['jumlah_hasil'],
                    $angka($b['metrik']['pencapaian_target']),
                    $angka($b['metrik']['ketepatan_waktu']),
                    $angka($b['metrik']['konsistensi']),
                    $angka($b['skor']),
                    $b['bonus']?->name ?? '',
                    $b['bonus']?->bonus_amount ?? '',
                ]);
            }

            fclose($keluaran);
        }, $nama . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function susun(Request $request): array
    {
        $request->validate([
            'supervisor_id' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();
        $awal = $dari->copy()->startOfDay();
        $akhir = $sampai->copy()->endOfDay();

        $supervisorId = $request->filled('supervisor_id') ? (int) $request->supervisor_id : null;

        $farmers = User::where('role', 'farmer')
            ->where('is_active', true)
            ->when($supervisorId, fn ($q) => $q->where('supervisor_id', $supervisorId))
            ->orderBy('name')
            ->get();

        $aturan = BonusRule::where('is_active', true)->orderByDesc('min_score')->get();

        $baris = ProductivityScore::urutkan(ProductivityScore::hitung($farmers, $dari, $sampai))
            ->map(function ($b) use ($aturan) {
                $b['bonus'] = ProductivityScore::bonusUntuk($b['skor'], $aturan);
                return $b;
            });

        $daftarSkor = $baris->pluck('skor')->filter(fn ($v) => $v !== null);

        $ringkasan = [
            'farmer_total' => $baris->count(),
            'farmer_dinilai' => $daftarSkor->count(),
            'rata_skor' => $daftarSkor->count() > 0 ? round($daftarSkor->avg(), 2) : null,
            'skor_tertinggi' => $daftarSkor->count() > 0 ? $daftarSkor->max() : null,
            'skor_terendah' => $daftarSkor->count() > 0 ? $daftarSkor->min() : null,
            'jumlah_penugasan' => $baris->sum('jumlah_penugasan'),
            'jumlah_hasil' => $baris->sum('jumlah_hasil'),
            'layak_bonus' => $baris->filter(fn ($b) => $b['bonus'] !== null)->count(),
            'total_bonus' => $baris->sum(fn ($b) => (int) ($b['bonus']?->bonus_amount ?? 0)),
        ];

        // Hasil terverifikasi per material (penugasan yang dibagikan dalam periode)
        $idPenugasan = TaskAssignment::whereIn('farmer_id', $farmers->pluck('id'))
            ->whereBetween('created_at', [$awal, $akhir])
            ->pluck('id');

        $perMaterial = FarmingResult::whereIn('task_assignment_id', $idPenugasan)
            ->where('status', 'terverifikasi')
            ->selectRaw('material_id, SUM(amount) as total')
            ->groupBy('material_id')
            ->pluck('total', 'material_id');

        return [
            'baris' => $baris,
            'ringkasan' => $ringkasan,
            'perMaterial' => $perMaterial,
            'materials' => Material::whereIn('id', $perMaterial->keys())->get()->keyBy('id'),
            'games' => Game::pluck('name', 'id'),
            'supervisors' => User::where('role', 'supervisor')->orderBy('name')->pluck('name', 'id'),
            'namaPengguna' => User::pluck('name', 'id'),
            'namaSupervisor' => $supervisorId ? User::find($supervisorId)?->name : null,
            'supervisorId' => $supervisorId,
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ];
    }
}