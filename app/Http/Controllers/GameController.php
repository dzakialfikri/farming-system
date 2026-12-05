<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $games = Game::when($request->filled('q'), function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->q . '%');
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('games.index', compact('games'));
    }

    public function create()
    {
        return view('games.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $game = new Game();
        $this->isi($game, $data, $request);
        $game->save();

        return redirect()->route('games.index')
            ->with('success', 'Game berhasil ditambahkan.');
    }

    public function edit(Game $game)
    {
        return view('games.edit', compact('game'));
    }

    public function update(Request $request, Game $game): RedirectResponse
    {
        $data = $this->validasi($request, $game->id);
        $this->isi($game, $data, $request);
        $game->save();

        return redirect()->route('games.index')
            ->with('success', 'Data game berhasil diperbarui.');
    }

    public function toggle(Game $game): RedirectResponse
    {
        $game->is_active = ! $game->is_active;
        $game->save();

        return back()->with('success', $game->is_active
            ? 'Game ' . $game->name . ' diaktifkan.'
            : 'Game ' . $game->name . ' dinonaktifkan.');
    }

    private function validasi(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('games', 'name')->ignore($id)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah dipakai.',
            'max' => ':attribute maksimal :max karakter.',
        ], [
            'name' => 'Nama game',
            'description' => 'Deskripsi',
        ]);
    }

    private function isi(Game $game, array $data, Request $request): void
    {
        $game->name = $data['name'];
        $game->description = $data['description'] ?? null;
        $game->is_active = $request->boolean('is_active');
    }
}