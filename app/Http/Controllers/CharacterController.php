<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CharacterController extends Controller
{
    public function index(Request $request)
    {
        $characters = Character::when($request->filled('game_id'), function ($query) use ($request) {
                $query->where('game_id', $request->game_id);
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->q . '%');
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $games = Game::orderBy('name')->pluck('name', 'id');

        return view('characters.index', compact('characters', 'games'));
    }

    public function create()
    {
        return view('characters.create', ['games' => $this->daftarGame()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $character = new Character();
        $this->isi($character, $data, $request);
        $character->save();

        return redirect()->route('characters.index')
            ->with('success', 'Karakter berhasil ditambahkan.');
    }

    public function edit(Character $character)
    {
        return view('characters.edit', [
            'character' => $character,
            'games' => $this->daftarGame($character->game_id),
        ]);
    }

    public function update(Request $request, Character $character): RedirectResponse
    {
        $data = $this->validasi($request, $character->id);
        $this->isi($character, $data, $request);
        $character->save();

        return redirect()->route('characters.index')
            ->with('success', 'Data karakter berhasil diperbarui.');
    }

    public function toggle(Character $character): RedirectResponse
    {
        $character->is_active = ! $character->is_active;
        $character->save();

        return back()->with('success', $character->is_active
            ? 'Karakter ' . $character->name . ' diaktifkan.'
            : 'Karakter ' . $character->name . ' dinonaktifkan.');
    }

    private function daftarGame(?int $gameSaatIni = null)
    {
        return Game::where('is_active', true)
            ->when($gameSaatIni, fn ($query) => $query->orWhere('id', $gameSaatIni))
            ->orderBy('name')
            ->get();
    }

    private function validasi(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'game_id' => ['required', Rule::exists('games', 'id')],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('characters', 'name')
                    ->where('game_id', $request->game_id)
                    ->ignore($id),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah ada di game ini.',
            'exists' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ], [
            'game_id' => 'Game',
            'name' => 'Nama karakter',
            'notes' => 'Catatan',
        ]);
    }

    private function isi(Character $character, array $data, Request $request): void
    {
        $character->game_id = $data['game_id'];
        $character->name = $data['name'];
        $character->notes = $data['notes'] ?? null;
        $character->is_active = $request->boolean('is_active');
    }
}