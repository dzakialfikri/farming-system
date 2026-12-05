<?php

namespace App\Http\Controllers;

use App\Models\FarmingResult;
use App\Models\Game;
use App\Models\GoldSale;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Support\GoldBalance;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'owner') {
            $stats = [
                'Karyawan aktif' => User::where('role', '!=', 'owner')->where('is_active', true)->count(),
                'Game terdaftar' => Game::count(),
                'Tugas aktif' => Task::where('is_active', true)->count(),
            ] + $this->kartuGold(null);
        } elseif ($user->role === 'supervisor') {
            $farmerIds = User::where('supervisor_id', $user->id)->pluck('id');
            $assignmentIds = TaskAssignment::whereIn('farmer_id', $farmerIds)->pluck('id');

            $stats = [
                'Farmer di tim' => $farmerIds->count(),
                'Penugasan berjalan' => TaskAssignment::whereIn('farmer_id', $farmerIds)
                    ->where('status', '!=', 'selesai')->count(),
                'Hasil menunggu verifikasi' => FarmingResult::whereIn('task_assignment_id', $assignmentIds)
                    ->where('status', 'menunggu')->count(),
            ] + $this->kartuGold($user->id);
        } else {
            $assignmentIds = TaskAssignment::where('farmer_id', $user->id)->pluck('id');

            $stats = [
                'Tugas saya' => $assignmentIds->count(),
                'Sedang dikerjakan' => TaskAssignment::where('farmer_id', $user->id)
                    ->where('status', 'sedang_dikerjakan')->count(),
                'Hasil menunggu verifikasi' => FarmingResult::whereIn('task_assignment_id', $assignmentIds)
                    ->where('status', 'menunggu')->count(),
            ];
        }

        return view('dashboard', compact('stats'));
    }

    private function kartuGold(?int $supervisorId): array
    {
        $namaGame = Game::pluck('name', 'id');
        $kartu = [];

        foreach (GoldBalance::saldoPerGame($supervisorId) as $gameId => $data) {
            $kartu['Saldo gold: ' . ($namaGame[$gameId] ?? 'Game')] = number_format($data['saldo'], 0, ',', '.');
        }

        $belumDibayar = GoldSale::when($supervisorId, function ($query) use ($supervisorId) {
                $query->where('sold_by', $supervisorId);
            })
            ->where('payment_status', 'belum_dibayar')
            ->sum('total_price');

        $kartu['Penjualan belum dibayar'] = 'Rp ' . number_format($belumDibayar, 0, ',', '.');

        return $kartu;
    }
}