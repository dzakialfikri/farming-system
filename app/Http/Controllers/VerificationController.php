<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Character;
use App\Models\FarmingResult;
use App\Models\Game;
use App\Models\Material;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function index(Request $request)
    {
        $farmers = $this->timFarmer()->pluck('name', 'id');
        $penugasan = TaskAssignment::whereIn('farmer_id', $farmers->keys())->get()->keyBy('id');

        $status = $request->query('status', 'menunggu');

        $idPenugasan = $request->filled('farmer_id')
            ? $penugasan->where('farmer_id', (int) $request->farmer_id)->keys()
            : $penugasan->keys();

        $results = FarmingResult::whereIn('task_assignment_id', $idPenugasan)
            ->when($status !== 'semua', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($status === 'menunggu', function ($query) {
                $query->orderBy('id');
            }, function ($query) {
                $query->orderByDesc('id');
            })
            ->get();

        return view('verifications.index', [
            'results' => $results,
            'farmers' => $farmers,
            'penugasan' => $penugasan,
            'tasks' => Task::all()->keyBy('id'),
            'materials' => Material::all()->keyBy('id'),
            'status' => $status,
        ]);
    }

    public function show(FarmingResult $result)
    {
        $assignment = $this->pastikanTimSaya($result);
        $task = Task::find($assignment->task_id);

        $logs = ActivityLog::where('task_assignment_id', $assignment->id)
            ->orderBy('started_at')
            ->get();

        $menitCatatan = $logs->sum(function ($log) {
            if (! $log->ended_at) {
                return 0;
            }

            return max(0, intdiv(
                Carbon::parse($log->ended_at)->timestamp - Carbon::parse($log->started_at)->timestamp,
                60
            ));
        });

        return view('verifications.show', [
            'result' => $result,
            'assignment' => $assignment,
            'task' => $task,
            'farmer' => User::find($assignment->farmer_id),
            'material' => Material::find($result->material_id),
            'game' => $task ? Game::find($task->game_id) : null,
            'karakter' => $assignment->character_id ? Character::find($assignment->character_id) : null,
            'verifikator' => $result->verified_by ? User::find($result->verified_by) : null,
            'logs' => $logs,
            'menitCatatan' => $menitCatatan,
        ]);
    }

    public function approve(FarmingResult $result): RedirectResponse
    {
        $this->pastikanTimSaya($result);

        if ($result->status !== 'menunggu') {
            return back()->with('error', 'Hasil ini sudah diproses sebelumnya.');
        }

        $result->status = 'terverifikasi';
        $result->verified_by = auth()->id();
        $result->verified_at = now();
        $result->reject_reason = null;
        $result->save();

        return redirect()->route('verifications.index')
            ->with('success', 'Hasil farming disetujui.');
    }

    public function reject(Request $request, FarmingResult $result): RedirectResponse
    {
        $this->pastikanTimSaya($result);

        if ($result->status !== 'menunggu') {
            return back()->with('error', 'Hasil ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'min' => ':attribute minimal :min karakter.',
            'max' => ':attribute maksimal :max karakter.',
        ], [
            'reject_reason' => 'Alasan penolakan',
        ]);

        $result->status = 'ditolak';
        $result->verified_by = auth()->id();
        $result->verified_at = now();
        $result->reject_reason = $data['reject_reason'];
        $result->save();

        return redirect()->route('verifications.index')
            ->with('success', 'Hasil farming ditolak. Farmer dapat memperbaiki dan mengirim ulang.');
    }

    private function timFarmer()
    {
        return User::where('role', 'farmer')
            ->where('supervisor_id', auth()->id())
            ->orderBy('name');
    }

    private function pastikanTimSaya(FarmingResult $result): TaskAssignment
    {
        $assignment = TaskAssignment::findOrFail($result->task_assignment_id);

        $anggota = $this->timFarmer()->where('id', $assignment->farmer_id)->exists();
        abort_unless($anggota, 404);

        return $assignment;
    }
}