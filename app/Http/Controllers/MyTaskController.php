<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Game;
use App\Models\Material;
use App\Models\Task;
use App\Models\TaskAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\FarmingResult;

class MyTaskController extends Controller
{
    public function index(Request $request)
    {
        $assignments = TaskAssignment::where('farmer_id', auth()->id())
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderByRaw("FIELD(status, 'sedang_dikerjakan', 'belum_dikerjakan', 'selesai')")
            ->orderByDesc('id')
            ->get();

        return view('mytasks.index', [
            'assignments' => $assignments,
            'tasks' => Task::all()->keyBy('id'),
            'materials' => Material::all()->keyBy('id'),
            'games' => Game::pluck('name', 'id'),
            'characters' => Character::pluck('name', 'id'),
        ]);
    }

    public function updateStatus(Request $request, TaskAssignment $assignment): RedirectResponse
    {
        abort_unless($assignment->farmer_id === auth()->id(), 404);

        $aksi = $request->validate([
            'status' => ['required', Rule::in(['sedang_dikerjakan', 'selesai'])],
        ])['status'];

        $tugas = Task::find($assignment->task_id);

        if ($aksi === 'sedang_dikerjakan' && $assignment->status === 'belum_dikerjakan') {
            if (! $tugas || ! $tugas->is_active) {
                return back()->with('error', 'Tugas ini sudah tidak aktif, hubungi Owner atau Supervisor.');
            }

            $assignment->status = 'sedang_dikerjakan';
            $assignment->started_at = now();
            $assignment->save();

            return back()->with('success', 'Tugas dimulai. Selamat bekerja!');
        }

        if ($aksi === 'selesai' && $assignment->status === 'sedang_dikerjakan') {
            $adaHasil = FarmingResult::where('task_assignment_id', $assignment->id)
                ->where('status', '!=', 'ditolak')
                ->exists();

            if (! $adaHasil) {
                return back()->with('error', 'Laporkan hasil farming dulu di menu Lapor Hasil sebelum menandai tugas selesai.');
            }

            $assignment->status = 'selesai';
            $assignment->finished_at = now();
            $assignment->save();

            return back()->with('success', 'Tugas ditandai selesai.');
        }

        return back()->with('error', 'Perubahan status tidak valid untuk tugas ini.');
    }
}