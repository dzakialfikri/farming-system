<?php

namespace App\Http\Controllers;

use App\Models\FarmingResult;
use App\Models\GoldDeposit;
use App\Models\GoldSale;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Support\ProductivityScore;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SupervisorPerformanceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();
        $awal = $dari->copy()->startOfDay();
        $akhir = $sampai->copy()->endOfDay();

        $baris = User::where('role', 'supervisor')
            ->orderBy('name')
            ->get()
            ->map(function ($s) use ($dari, $sampai, $awal, $akhir) {
                $timAktif = User::where('role', 'farmer')
                    ->where('is_active', true)
                    ->where('supervisor_id', $s->id)
                    ->get();

                $skor = ProductivityScore::hitung($timAktif, $dari, $sampai)
                    ->pluck('skor')
                    ->filter(fn ($v) => $v !== null);

                $semuaFarmer = User::where('role', 'farmer')->where('supervisor_id', $s->id)->pluck('id');
                $idPenugasan = TaskAssignment::whereIn('farmer_id', $semuaFarmer)->pluck('id');

                $menunggu = FarmingResult::whereIn('task_assignment_id', $idPenugasan)
                    ->where('status', 'menunggu')
                    ->count();

                $diputuskan = FarmingResult::where('verified_by', $s->id)
                    ->whereBetween('verified_at', [$awal, $akhir])
                    ->get();

                $rataJam = $diputuskan->count() > 0
                    ? $diputuskan->avg(function ($r) {
                        return (Carbon::parse($r->verified_at)->timestamp - Carbon::parse($r->created_at)->timestamp) / 3600;
                    })
                    : null;

                $setoran = GoldDeposit::where('recorded_by', $s->id)
                    ->whereBetween('deposit_date', [$awal->toDateString(), $akhir->toDateString()])
                    ->sum('gold_amount');

                $penjualan = GoldSale::where('sold_by', $s->id)->whereBetween('sold_at', [$awal, $akhir]);
                $terjual = (clone $penjualan)->sum('gold_amount');
                $nilai = (clone $penjualan)->sum('total_price');

                $piutang = GoldSale::where('sold_by', $s->id)
                    ->where('payment_status', 'belum_dibayar')
                    ->sum('total_price');

                return [
                    'supervisor' => $s,
                    'jumlah_farmer' => $timAktif->count(),
                    'rata_skor' => $skor->count() > 0 ? round($skor->avg(), 2) : null,
                    'farmer_berskor' => $skor->count(),
                    'menunggu' => $menunggu,
                    'diputuskan' => $diputuskan->count(),
                    'rata_jam' => $rataJam,
                    'setoran' => (int) $setoran,
                    'terjual' => (int) $terjual,
                    'persen_terjual' => $setoran > 0 ? $terjual / $setoran * 100 : null,
                    'nilai' => (int) $nilai,
                    'piutang' => (int) $piutang,
                ];
            })
            ->sortByDesc(fn ($b) => $b['rata_skor'] ?? -1)
            ->values();

        return view('performance.index', [
            'baris' => $baris,
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ]);
    }
}