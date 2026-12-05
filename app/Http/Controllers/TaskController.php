<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Material;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Task::when($request->filled('game_id'), function ($query) use ($request) {
                $query->where('game_id', $request->game_id);
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('title', 'like', '%' . $request->q . '%');
            })
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $games = Game::orderBy('name')->pluck('name', 'id');
        $materials = Material::all()->keyBy('id');

        return view('tasks.index', compact('tasks', 'games', 'materials'));
    }

    public function create()
    {
        return view('tasks.create', $this->dataForm());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $task = new Task();
        $this->isi($task, $data, $request);
        $task->created_by = auth()->id();
        $task->save();

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil ditambahkan.');
    }

    public function edit(Task $task)
    {
        return view('tasks.edit', ['task' => $task] + $this->dataForm($task));
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $data = $this->validasi($request);
        $this->isi($task, $data, $request);
        $task->save();

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil diperbarui.');
    }

    public function toggle(Task $task): RedirectResponse
    {
        $task->is_active = ! $task->is_active;
        $task->save();

        return back()->with('success', $task->is_active
            ? 'Tugas ' . $task->title . ' diaktifkan.'
            : 'Tugas ' . $task->title . ' dinonaktifkan.');
    }

    private function dataForm(?Task $task = null): array
    {
        $games = Game::where('is_active', true)
            ->when($task, fn ($query) => $query->orWhere('id', $task->game_id))
            ->orderBy('name')
            ->get();

        $materials = Material::where('is_active', true)
            ->when($task, fn ($query) => $query->orWhere('id', $task->material_id))
            ->orderBy('name')
            ->get();

        return compact('games', 'materials');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'game_id' => ['required', Rule::exists('games', 'id')],
            'material_id' => [
                'required',
                Rule::exists('materials', 'id')->where('game_id', $request->game_id),
            ],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'target_amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'start_date' => ['nullable', 'date'],
            'due_date' => [
                'nullable', 'date',
                Rule::when($request->filled('start_date'), 'after_or_equal:start_date'),
            ],
        ], [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute tidak valid untuk game yang dipilih.',
            'max' => ':attribute maksimal :max karakter.',
            'integer' => ':attribute harus berupa angka bulat.',
            'date' => 'Format :attribute tidak valid.',
            'after_or_equal' => ':attribute tidak boleh sebelum tanggal mulai.',
            'target_amount.min' => 'Target minimal 1.',
            'target_amount.max' => 'Target terlalu besar.',
        ], [
            'game_id' => 'Game',
            'material_id' => 'Material',
            'title' => 'Nama tugas',
            'description' => 'Deskripsi',
            'target_amount' => 'Target',
            'start_date' => 'Tanggal mulai',
            'due_date' => 'Tenggat',
        ]);
    }

    private function isi(Task $task, array $data, Request $request): void
    {
        $task->game_id = $data['game_id'];
        $task->material_id = $data['material_id'];
        $task->title = $data['title'];
        $task->description = $data['description'] ?? null;
        $task->target_amount = $data['target_amount'];
        $task->start_date = $data['start_date'] ?? null;
        $task->due_date = $data['due_date'] ?? null;
        $task->is_active = $request->boolean('is_active');
    }
}