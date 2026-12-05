<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GoldSale;
use App\Models\User;
use App\Support\GoldBalance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GoldSaleReportController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'game_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['belum_dibayar', 'lunas'])],
            'sold_by' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->subDays(29);
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();

        $penjualFilter = $user->role === 'supervisor'
            ? $user->id
            : ($request->filled('sold_by') ? (int) $request->sold_by : null);

        $query = GoldSale::when($penjualFilter, function ($q) use ($penjualFilter) {
                $q->where('sold_by', $penjualFilter);
            })
            ->whereBetween('sold_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->when($request->filled('game_id'), function ($q) use ($request) {
                $q->where('game_id', (int) $request->game_id);
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('payment_status', $request->status);
            });

        $jumlahTransaksi = (clone $query)->count();
        $totalGold = (clone $query)->sum('gold_amount');
        $totalNilai = (clone $query)->sum('total_price');
        $totalLunas = (clone $query)->where('payment_status', 'lunas')->sum('total_price');
        $totalBelum = (clone $query)->where('payment_status', 'belum_dibayar')->sum('total_price');

        $perGame = (clone $query)
            ->selectRaw('game_id, COUNT(*) as jumlah, SUM(gold_amount) as gold, SUM(total_price) as nilai')
            ->groupBy('game_id')
            ->get();

        $sales = $query->orderByDesc('sold_at')->orderByDesc('id')->limit(200)->get();

        return view('reports.sales', [
            'sales' => $sales,
            'games' => Game::orderBy('name')->pluck('name', 'id'),
            'penjual' => User::where('role', 'supervisor')->orderBy('name')->pluck('name', 'id'),
            'semuaUser' => User::pluck('name', 'id'),
            'saldo' => GoldBalance::saldoPerGame($penjualFilter),
            'perGame' => $perGame,
            'jumlahTransaksi' => $jumlahTransaksi,
            'totalGold' => $totalGold,
            'totalNilai' => $totalNilai,
            'totalLunas' => $totalLunas,
            'totalBelum' => $totalBelum,
            'adalahOwner' => $user->role === 'owner',
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ]);
    }
}