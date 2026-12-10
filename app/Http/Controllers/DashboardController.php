<?php

namespace App\Http\Controllers;

use App\Support\DashboardData;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $d = match ($user->role) {
            'owner' => DashboardData::owner(),
            'supervisor' => DashboardData::supervisor($user),
            default => DashboardData::farmer($user),
        };

        return view('dashboard', [
            'peran' => $user->role,
            'd' => $d,
            'grafik' => $d['grafik'],
        ]);
    }
}