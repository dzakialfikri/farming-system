<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GoldRate;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GoldRateController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['game_id' => ['nullable', 'integer']]);

        $games = Game::orderBy('name')->get();
        $hariIni = now()->toDateString();

        // Rate yang berlaku saat ini untuk tiap game aktif
        $saatIni = [];
        foreach ($games->where('is_active', true) as $game) {
            $saatIni[$game->id] = GoldRate::where('game_id', $game->id)
                ->where('effective_date', '<=', $hariIni)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->first();
        }

        $rates = GoldRate::when($request->filled('game_id'), function ($query) use ($request) {
                $query->where('game_id', (int) $request->game_id);
            })
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return view('rates.index', [
            'games' => $games,
            'gamesMap' => $games->pluck('name', 'id'),
            'saatIni' => $saatIni,
            'rates' => $rates,
            'pencatat' => User::pluck('name', 'id'),
            'hariIni' => $hariIni,
        ]);
    }

    public function create()
    {
        return view('rates.create', [
            'games' => Game::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'game_id' => ['required', Rule::exists('games', 'id')->where('is_active', true)],
            'unit_gold' => ['required', 'integer', 'min:1', 'max:1000000'],
            'price' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'effective_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute terlalu besar.',
            'date' => 'Format :attribute tidak valid.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ], [
            'game_id' => 'Game',
            'unit_gold' => 'Satuan gold',
            'price' => 'Harga',
            'effective_date' => 'Tanggal berlaku',
            'note' => 'Catatan',
        ]);

        $rate = new GoldRate();
        $rate->game_id = $data['game_id'];
        $rate->created_by = auth()->id();
        $rate->unit_gold = $data['unit_gold'];
        $rate->price = $data['price'];
        $rate->effective_date = $data['effective_date'];
        $rate->note = $data['note'] ?? null;
        $rate->save();

        return redirect()->route('rates.index')
            ->with('success', 'Rate gold berhasil ditambahkan.');
    }
}