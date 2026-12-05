<?php

namespace App\Http\Controllers;

use App\Models\ScoringCriterion;
use App\Models\User;
use App\Support\ProductivityScore;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TeamProductivityController extends Controller
{
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);

        $farmers = User::where('role', 'farmer')
            ->where('is_active', true)
            ->where('supervisor_id', auth()->id())
            ->orderBy('name')
            ->get();

        $baris = ProductivityScore::urutkan(ProductivityScore::hitung($farmers, $dari, $sampai));

        return view('teamscore.index', [
            'baris' => $baris,
            'kriteria' => ScoringCriterion::where('is_active', true)->whereNotNull('metric')->orderByDesc('weight')->get(),
            'metrik' => ProductivityScore::METRIK,
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ]);
    }

    public function show(Request $request, User $farmer)
    {
        abort_unless($farmer->role === 'farmer' && $farmer->supervisor_id === auth()->id(), 404);

        [$dari, $sampai] = $this->periode($request);

        return view('productivity.detail', ProductivityScore::dataHalaman($farmer, $dari, $sampai) + [
            'judul' => 'Rincian Skor',
            'kembali' => route('teamscore.index'),
            'aksi' => route('teamscore.show', $farmer),
            'supervisorNama' => auth()->user()->name,
        ]);
    }

    private function periode(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        return [
            $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfMonth(),
            $request->filled('sampai') ? Carbon::parse($request->sampai) : now(),
        ];
    }
}