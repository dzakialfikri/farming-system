<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Character;
use App\Models\Task;
use App\Models\TaskAssignment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $penugasan = $this->penugasanSaya()->get();

        $logs = ActivityLog::whereIn('task_assignment_id', $penugasan->pluck('id'))
            ->when($request->filled('task_assignment_id'), function ($query) use ($request) {
                $query->where('task_assignment_id', $request->task_assignment_id);
            })
            ->orderByDesc('started_at')
            ->get();

        return view('activities.index', [
            'logs' => $logs,
            'penugasan' => $penugasan,
            'penugasanMap' => $penugasan->keyBy('id'),
            'tasks' => Task::all()->keyBy('id'),
        ]);
    }

    public function create()
    {
        return view('activities.create', $this->dataForm() + ['log' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['task_assignment_id' => [
                'required',
                Rule::exists('task_assignments', 'id')
                    ->where('farmer_id', auth()->id())
                    ->where('status', 'sedang_dikerjakan'),
            ]] + $this->aturanWaktu(),
            $this->pesan(),
            $this->namaKolom()
        );

        $log = new ActivityLog();
        $log->task_assignment_id = $data['task_assignment_id'];
        $this->isi($log, $data);
        $log->save();

        return redirect()->route('activities.index')
            ->with('success', 'Aktivitas berhasil dicatat.');
    }

    public function edit(ActivityLog $activity)
    {
        $this->pastikanMilikSaya($activity);

        return view('activities.edit', $this->dataForm() + ['log' => $activity]);
    }

    public function update(Request $request, ActivityLog $activity): RedirectResponse
    {
        $this->pastikanMilikSaya($activity);

        $data = $request->validate($this->aturanWaktu(), $this->pesan(), $this->namaKolom());
        $this->isi($activity, $data);
        $activity->save();

        return redirect()->route('activities.index')
            ->with('success', 'Catatan aktivitas berhasil diperbarui.');
    }

    private function penugasanSaya()
    {
        return TaskAssignment::where('farmer_id', auth()->id())->orderByDesc('id');
    }

    private function pastikanMilikSaya(ActivityLog $log): void
    {
        $milikSaya = TaskAssignment::where('id', $log->task_assignment_id)
            ->where('farmer_id', auth()->id())
            ->exists();

        abort_unless($milikSaya, 404);
    }

    private function dataForm(): array
    {
        return [
            'penugasan' => $this->penugasanSaya()->where('status', 'sedang_dikerjakan')->get(),
            'tasks' => Task::all()->keyBy('id'),
            'characters' => Character::pluck('name', 'id'),
        ];
    }

    private function aturanWaktu(): array
    {
        return [
            'started_at' => ['required', 'date', 'before_or_equal:now'],
            'ended_at' => ['nullable', 'date', 'after:started_at', 'before_or_equal:now'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function pesan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'exists' => 'Pilih tugas yang sedang dikerjakan.',
            'date' => 'Format :attribute tidak valid.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
            'after' => ':attribute harus setelah waktu mulai.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    private function namaKolom(): array
    {
        return [
            'task_assignment_id' => 'Tugas',
            'started_at' => 'Waktu mulai',
            'ended_at' => 'Waktu selesai',
            'location' => 'Lokasi atau rute',
            'notes' => 'Catatan',
        ];
    }

    private function isi(ActivityLog $log, array $data): void
    {
        $log->started_at = Carbon::parse($data['started_at'])->format('Y-m-d H:i:s');
        $log->ended_at = ! empty($data['ended_at'])
            ? Carbon::parse($data['ended_at'])->format('Y-m-d H:i:s')
            : null;
        $log->location = $data['location'] ?? null;
        $log->notes = $data['notes'] ?? null;
    }
}