<?php

namespace App\Http\Controllers;

use App\Models\FarmingResult;
use App\Models\Material;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Support\ProductivityScore;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();

        $farmer = auth()->user();
        $penugasan = TaskAssignment::where('farmer_id', $farmer->id)->get();

        $hasilTerbaru = FarmingResult::whereIn('task_assignment_id', $penugasan->pluck('id'))
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('history.index', ProductivityScore::dataHalaman($farmer, $dari, $sampai) + [
            'hasilTerbaru' => $hasilTerbaru,
            'penugasanMap' => $penugasan->keyBy('id'),
            'tasks' => Task::all()->keyBy('id'),
            'materials' => Material::all()->keyBy('id'),
        ]);
    }
}