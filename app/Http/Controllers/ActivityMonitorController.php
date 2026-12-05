<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\FarmingResult;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ActivityMonitorController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'farmer_id' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $farmers = User::where('role', 'farmer')
            ->where('supervisor_id', auth()->id())
            ->orderBy('name')
            ->get();

        $penugasan = TaskAssignment::whereIn('farmer_id', $farmers->pluck('id'))->get();
        $penugasanMap = $penugasan->keyBy('id');

        $hitungMenit = function ($log) {
            if (! $log->ended_at) {
                return 0;
            }

            return max(0, intdiv(
                Carbon::parse($log->ended_at)->timestamp - Carbon::parse($log->started_at)->timestamp,
                60
            ));
        };

        $semuaLog = ActivityLog::whereIn('task_assignment_id', $penugasan->pluck('id'))->get();
        $menunggu = FarmingResult::whereIn('task_assignment_id', $penugasan->pluck('id'))
            ->where('status', 'menunggu')
            ->get();
        $batasTujuhHari = now()->subDays(7);

        $ringkasan = $farmers->map(function ($farmer) use ($penugasan, $semuaLog, $menunggu, $hitungMenit, $batasTujuhHari) {
            $milik = $penugasan->where('farmer_id', $farmer->id);
            $idMilik = $milik->pluck('id');
            $logFarmer = $semuaLog->whereIn('task_assignment_id', $idMilik);

            return [
                'farmer' => $farmer,
                'sedang' => $milik->where('status', 'sedang_dikerjakan')->count(),
                'belum' => $milik->where('status', 'belum_dikerjakan')->count(),
                'selesai' => $milik->where('status', 'selesai')->count(),
                'terakhir' => $logFarmer->max('started_at'),
                'menit7' => $logFarmer
                    ->filter(fn ($log) => Carbon::parse($log->started_at)->gte($batasTujuhHari))
                    ->sum($hitungMenit),
                'menunggu' => $menunggu->whereIn('task_assignment_id', $idMilik)->count(),
            ];
        });

        $dari = $request->filled('dari')
            ? Carbon::parse($request->dari)->startOfDay()
            : now()->subDays(6)->startOfDay();
        $sampai = $request->filled('sampai')
            ? Carbon::parse($request->sampai)->endOfDay()
            : now()->endOfDay();

        $idDisaring = $request->filled('farmer_id')
            ? $penugasan->where('farmer_id', (int) $request->farmer_id)->pluck('id')
            : $penugasan->pluck('id');

        $logs = ActivityLog::whereIn('task_assignment_id', $idDisaring)
            ->whereBetween('started_at', [$dari, $sampai])
            ->orderByDesc('started_at')
            ->limit(200)
            ->get();

        $logs->each(fn ($log) => $log->setAttribute('menit', $hitungMenit($log)));

        return view('monitoring.activities', [
            'ringkasan' => $ringkasan,
            'logs' => $logs,
            'farmers' => $farmers->pluck('name', 'id'),
            'penugasanMap' => $penugasanMap,
            'tasks' => Task::all()->keyBy('id'),
            'dari' => $dari->format('Y-m-d'),
            'sampai' => $sampai->format('Y-m-d'),
        ]);
    }
}