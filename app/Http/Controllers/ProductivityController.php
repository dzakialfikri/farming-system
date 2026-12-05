<?php

namespace App\Http\Controllers;

use App\Models\BonusRule;
use App\Models\ScoringCriterion;
use App\Models\User;
use App\Support\ProductivityScore;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProductivityController extends Controller
{
    public function ranking(Request $request)
    {
        return view('productivity.ranking', $this->susun($request));
    }

    public function recommendations(Request $request)
    {
        $data = $this->susun($request);

        $aturan = BonusRule::where('is_active', true)->orderByDesc('min_score')->get();

        $layak = $data['baris']
            ->map(function ($b) use ($aturan) {
                $b['bonus'] = ProductivityScore::bonusUntuk($b['skor'], $aturan);
                return $b;
            })
            ->filter(fn ($b) => $b['bonus'] !== null)
            ->values();

        $data['layak'] = $layak;
        $data['aturan'] = $aturan;
        $data['totalBonus'] = $layak->sum(fn ($b) => (int) $b['bonus']->bonus_amount);

        return view('productivity.recommendations', $data);
    }

    public function detail(Request $request, User $farmer)
    {
        abort_unless($farmer->role === 'farmer', 404);

        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();

        return view('productivity.detail', ProductivityScore::dataHalaman($farmer, $dari, $sampai) + [
            'judul' => 'Rincian Skor',
            'kembali' => route('ranking.index'),
            'aksi' => route('ranking.show', $farmer),
            'supervisorNama' => User::find($farmer->supervisor_id)?->name,
        ]);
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

        $farmers = User::where('role', 'farmer')
            ->where('is_active', true)
            ->when($request->filled('supervisor_id'), function ($q) use ($request) {
                $q->where('supervisor_id', (int) $request->supervisor_id);
            })
            ->orderBy('name')
            ->get();

        $baris = ProductivityScore::urutkan(ProductivityScore::hitung($farmers, $dari, $sampai));

        return [
            'baris' => $baris,
            'supervisors' => User::where('role', 'supervisor')->orderBy('name')->pluck('name', 'id'),
            'namaPengguna' => User::pluck('name', 'id'),
            'kriteria' => ScoringCriterion::where('is_active', true)->whereNotNull('metric')->orderByDesc('weight')->get(),
            'metrik' => ProductivityScore::METRIK,
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ];
    }
}