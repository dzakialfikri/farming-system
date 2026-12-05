<?php

namespace App\Http\Controllers;

use App\Models\FarmingResult;
use App\Models\Material;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FarmingResultController extends Controller
{
    public function index(Request $request)
    {
        $penugasan = TaskAssignment::where('farmer_id', auth()->id())->orderByDesc('id')->get();

        $results = FarmingResult::whereIn('task_assignment_id', $penugasan->pluck('id'))
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderByDesc('id')
            ->get();

        return view('results.index', [
            'results' => $results,
            'penugasanMap' => $penugasan->keyBy('id'),
            'tasks' => Task::all()->keyBy('id'),
            'materials' => Material::all()->keyBy('id'),
        ]);
    }

    public function create()
    {
        return view('results.create', $this->dataForm() + ['result' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturan(true), $this->pesan(), $this->namaKolom());
        $this->pastikanDurasi($data);

        $assignment = TaskAssignment::findOrFail($data['task_assignment_id']);
        $task = Task::findOrFail($assignment->task_id);

        $result = new FarmingResult();
        $result->task_assignment_id = $assignment->id;
        $result->material_id = $task->material_id;
        $result->amount = $data['amount'];
        $result->duration_minutes = ($data['hours'] * 60) + $data['minutes'];
        $result->proof_path = $request->file('proof')->store('proofs', 'local');
        $result->notes = $data['notes'] ?? null;
        $result->status = 'menunggu';
        $result->save();

        return redirect()->route('results.index')
            ->with('success', 'Hasil farming berhasil dilaporkan dan menunggu verifikasi Supervisor.');
    }

    public function edit(FarmingResult $result)
    {
        $this->pastikanMilikSaya($result);

        if ($result->status === 'terverifikasi') {
            return redirect()->route('results.index')
                ->with('error', 'Hasil yang sudah terverifikasi tidak bisa diubah.');
        }

        return view('results.edit', $this->dataForm() + ['result' => $result]);
    }

    public function update(Request $request, FarmingResult $result): RedirectResponse
    {
        $this->pastikanMilikSaya($result);

        if ($result->status === 'terverifikasi') {
            return redirect()->route('results.index')
                ->with('error', 'Hasil yang sudah terverifikasi tidak bisa diubah.');
        }

        $data = $request->validate($this->aturan(false), $this->pesan(), $this->namaKolom());
        $this->pastikanDurasi($data);

        $result->amount = $data['amount'];
        $result->duration_minutes = ($data['hours'] * 60) + $data['minutes'];
        $result->notes = $data['notes'] ?? null;

        if ($request->hasFile('proof')) {
            if ($result->proof_path) {
                Storage::disk('local')->delete($result->proof_path);
            }
            $result->proof_path = $request->file('proof')->store('proofs', 'local');
        }

        // Dikirim ulang: kembali menunggu verifikasi
        $result->status = 'menunggu';
        $result->verified_by = null;
        $result->verified_at = null;
        $result->reject_reason = null;
        $result->save();

        return redirect()->route('results.index')
            ->with('success', 'Hasil farming diperbarui dan menunggu verifikasi Supervisor.');
    }

    public function proof(FarmingResult $result)
    {
        $assignment = TaskAssignment::findOrFail($result->task_assignment_id);
        $user = auth()->user();

        $boleh = $user->role === 'owner'
            || $assignment->farmer_id === $user->id
            || ($user->role === 'supervisor'
                && User::where('id', $assignment->farmer_id)->where('supervisor_id', $user->id)->exists());

        abort_unless($boleh, 403);
        abort_unless($result->proof_path && Storage::disk('local')->exists($result->proof_path), 404);

        return response()->file(Storage::disk('local')->path($result->proof_path));
    }

    private function dataForm(): array
    {
        return [
            'penugasan' => TaskAssignment::where('farmer_id', auth()->id())
                ->whereIn('status', ['sedang_dikerjakan', 'selesai'])
                ->orderByDesc('id')
                ->get(),
            'tasks' => Task::all()->keyBy('id'),
            'materials' => Material::all()->keyBy('id'),
        ];
    }

    private function pastikanMilikSaya(FarmingResult $result): void
    {
        $milikSaya = TaskAssignment::where('id', $result->task_assignment_id)
            ->where('farmer_id', auth()->id())
            ->exists();

        abort_unless($milikSaya, 404);
    }

    private function pastikanDurasi(array $data): void
    {
        if (($data['hours'] * 60) + $data['minutes'] < 1) {
            throw ValidationException::withMessages([
                'hours' => 'Durasi minimal 1 menit.',
            ]);
        }
    }

    private function aturan(bool $baru): array
    {
        $aturan = [
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'hours' => ['required', 'integer', 'min:0', 'max:99'],
            'minutes' => ['required', 'integer', 'min:0', 'max:59'],
            'proof' => [$baru ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($baru) {
            $aturan['task_assignment_id'] = [
                'required',
                Rule::exists('task_assignments', 'id')
                    ->where('farmer_id', auth()->id())
                    ->whereIn('status', ['sedang_dikerjakan', 'selesai']),
            ];
        }

        return $aturan;
    }

    private function pesan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'exists' => 'Pilih tugas yang sedang dikerjakan atau sudah selesai.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute tidak boleh kurang dari :min.',
            'max' => ':attribute terlalu besar.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat JPG, PNG, atau WEBP.',
            'uploaded' => 'Unggahan gagal. Ukuran file mungkin terlalu besar.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }

    private function namaKolom(): array
    {
        return [
            'task_assignment_id' => 'Tugas',
            'amount' => 'Jumlah hasil',
            'hours' => 'Jam',
            'minutes' => 'Menit',
            'proof' => 'Bukti screenshot',
            'notes' => 'Catatan',
        ];
    }
}