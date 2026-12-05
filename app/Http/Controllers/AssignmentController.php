<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Character;
use App\Models\FarmingResult;
use App\Models\Material;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $farmers = $this->timFarmer(false)->pluck('name', 'id');

        $assignments = TaskAssignment::whereIn('farmer_id', $farmers->keys())
            ->when($request->filled('farmer_id'), function ($query) use ($request) {
                $query->where('farmer_id', $request->farmer_id);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderByDesc('id')
            ->get();

        $tasks = Task::all()->keyBy('id');
        $materials = Material::all()->keyBy('id');
        $characters = Character::pluck('name', 'id');

        return view('assignments.index', compact('assignments', 'farmers', 'tasks', 'materials', 'characters'));
    }

    public function create()
    {
        return view('assignments.create', [
            'tasks' => Task::where('is_active', true)->orderBy('title')->get(),
            'farmers' => $this->timFarmer(true)->get(),
            'characters' => Character::where('is_active', true)->orderBy('name')->get(),
            'materials' => Material::all()->keyBy('id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $task = Task::find($request->task_id);

        $data = $request->validate([
            'task_id' => ['required', Rule::exists('tasks', 'id')->where('is_active', true)],
            'farmer_id' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('role', 'farmer')
                    ->where('supervisor_id', auth()->id())
                    ->where('is_active', true),
                Rule::unique('task_assignments', 'farmer_id')->where(function ($query) use ($request) {
                    $query->where('task_id', $request->task_id)
                          ->where('status', '!=', 'selesai');
                }),
            ],
            'character_id' => [
                'nullable',
                Rule::exists('characters', 'id')
                    ->where('game_id', $task?->game_id)
                    ->where('is_active', true),
            ],
        ], [
            'required' => ':attribute wajib dipilih.',
            'exists' => ':attribute tidak valid.',
            'farmer_id.unique' => 'Farmer ini masih memegang tugas tersebut.',
        ], [
            'task_id' => 'Tugas',
            'farmer_id' => 'Farmer',
            'character_id' => 'Karakter',
        ]);

        $assignment = new TaskAssignment();
        $assignment->task_id = $data['task_id'];
        $assignment->farmer_id = $data['farmer_id'];
        $assignment->character_id = $data['character_id'] ?? null;
        $assignment->assigned_by = auth()->id();
        $assignment->status = 'belum_dikerjakan';
        $assignment->save();

        $namaFarmer = User::find($data['farmer_id'])?->name;

        return redirect()->route('assignments.index')
            ->with('success', 'Tugas berhasil dibagikan ke ' . $namaFarmer . '.');
    }

    public function destroy(TaskAssignment $assignment): RedirectResponse
    {
        $anggotaTim = User::where('supervisor_id', auth()->id())->pluck('id');
        abort_unless($anggotaTim->contains($assignment->farmer_id), 404);

        $sudahDikerjakan = $assignment->status !== 'belum_dikerjakan'
            || ActivityLog::where('task_assignment_id', $assignment->id)->exists()
            || FarmingResult::where('task_assignment_id', $assignment->id)->exists();

        if ($sudahDikerjakan) {
            return back()->withErrors(['batal' => 'Penugasan yang sudah dikerjakan tidak bisa dibatalkan.']);
        }

        $assignment->delete();

        return back()->with('success', 'Penugasan dibatalkan.');
    }

    private function timFarmer(bool $aktifSaja)
    {
        return User::where('role', 'farmer')
            ->where('supervisor_id', auth()->id())
            ->when($aktifSaja, fn ($query) => $query->where('is_active', true))
            ->orderBy('name');
    }
}