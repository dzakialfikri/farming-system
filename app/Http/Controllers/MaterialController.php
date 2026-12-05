<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    public function index(Request $request)
    {
        $materials = Material::when($request->filled('game_id'), function ($query) use ($request) {
                $query->where('game_id', $request->game_id);
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->q . '%');
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $games = Game::orderBy('name')->pluck('name', 'id');

        return view('materials.index', compact('materials', 'games'));
    }

    public function create()
    {
        return view('materials.create', ['games' => $this->daftarGame()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $material = new Material();
        $this->isi($material, $data, $request);
        $material->save();

        return redirect()->route('materials.index')
            ->with('success', 'Material berhasil ditambahkan.');
    }

    public function edit(Material $material)
    {
        return view('materials.edit', [
            'material' => $material,
            'games' => $this->daftarGame($material->game_id),
        ]);
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $data = $this->validasi($request, $material->id);
        $this->isi($material, $data, $request);
        $material->save();

        return redirect()->route('materials.index')
            ->with('success', 'Data material berhasil diperbarui.');
    }

    public function toggle(Material $material): RedirectResponse
    {
        $material->is_active = ! $material->is_active;
        $material->save();

        return back()->with('success', $material->is_active
            ? 'Material ' . $material->name . ' diaktifkan.'
            : 'Material ' . $material->name . ' dinonaktifkan.');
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
                Rule::unique('materials', 'name')
                    ->where('game_id', $request->game_id)
                    ->ignore($id),
            ],
            'unit' => ['required', 'string', 'max:30'],
        ], [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah ada di game ini.',
            'exists' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
        ], [
            'game_id' => 'Game',
            'name' => 'Nama material',
            'unit' => 'Satuan',
        ]);
    }

    private function isi(Material $material, array $data, Request $request): void
    {
        $material->game_id = $data['game_id'];
        $material->name = $data['name'];
        $material->unit = $data['unit'];
        $material->is_active = $request->boolean('is_active');
    }
}