<?php

namespace App\Http\Controllers;

use App\Models\FarmingResult;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class TeamController extends Controller
{
    public function index()
    {
        $anggota = User::where('role', 'farmer')
            ->where('supervisor_id', auth()->id())
            ->orderBy('name')
            ->get();

        $tersedia = User::where('role', 'farmer')
            ->where('is_active', true)
            ->whereNull('supervisor_id')
            ->orderBy('name')
            ->get();

        $beban = TaskAssignment::whereIn('farmer_id', $anggota->pluck('id'))
            ->where('status', '!=', 'selesai')
            ->get()
            ->groupBy('farmer_id')
            ->map->count();

        return view('team.index', compact('anggota', 'tersedia', 'beban'));
    }

    public function add(User $farmer): RedirectResponse
    {
        abort_unless($farmer->role === 'farmer', 404);

        if (! $farmer->is_active || $farmer->supervisor_id !== null) {
            return back()->with('error', 'Farmer ini tidak tersedia untuk ditambahkan ke tim.');
        }

        $farmer->supervisor_id = auth()->id();
        $farmer->save();

        return back()->with('success', $farmer->name . ' ditambahkan ke tim Anda.');
    }

    public function remove(User $farmer): RedirectResponse
    {
        abort_unless($farmer->role === 'farmer' && $farmer->supervisor_id === auth()->id(), 404);

        $masihBerjalan = TaskAssignment::where('farmer_id', $farmer->id)
            ->where('status', '!=', 'selesai')
            ->exists();

        $hasilMenunggu = FarmingResult::whereIn(
                'task_assignment_id',
                TaskAssignment::where('farmer_id', $farmer->id)->select('id')
            )
            ->where('status', 'menunggu')
            ->exists();

        if ($masihBerjalan || $hasilMenunggu) {
            return back()->with('error', $farmer->name . ' masih punya tugas yang belum selesai atau hasil yang belum diverifikasi, jadi belum bisa dikeluarkan dari tim.');
        }

        $farmer->supervisor_id = null;
        $farmer->save();

        return back()->with('success', $farmer->name . ' dikeluarkan dari tim Anda.');
    }
}