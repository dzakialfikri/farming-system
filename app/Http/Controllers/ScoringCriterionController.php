<?php

namespace App\Http\Controllers;

use App\Models\ScoringCriterion;
use App\Support\ProductivityScore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScoringCriterionController extends Controller
{
    public function index()
    {
        $kriteria = ScoringCriterion::orderByDesc('is_active')->orderByDesc('weight')->get();

        return view('criteria.index', [
            'kriteria' => $kriteria,
            'totalBobot' => $kriteria->where('is_active', true)->sum('weight'),
            'metrik' => ProductivityScore::METRIK,
        ]);
    }

    public function create()
    {
        return view('criteria.form', $this->dataForm(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $kriteria = new ScoringCriterion();
        $this->isi($kriteria, $data, $request);
        $kriteria->save();

        return redirect()->route('criteria.index')
            ->with('success', 'Kriteria penilaian berhasil ditambahkan.');
    }

    public function edit(ScoringCriterion $criterion)
    {
        return view('criteria.form', $this->dataForm($criterion));
    }

    public function update(Request $request, ScoringCriterion $criterion): RedirectResponse
    {
        $data = $this->validasi($request, $criterion->id);
        $this->isi($criterion, $data, $request);
        $criterion->save();

        return redirect()->route('criteria.index')
            ->with('success', 'Kriteria penilaian berhasil diperbarui.');
    }

    public function toggle(ScoringCriterion $criterion): RedirectResponse
    {
        $criterion->is_active = ! $criterion->is_active;
        $criterion->save();

        return back()->with('success', $criterion->is_active
            ? 'Kriteria ' . $criterion->name . ' diaktifkan.'
            : 'Kriteria ' . $criterion->name . ' dinonaktifkan.');
    }

    private function dataForm(?ScoringCriterion $criterion): array
    {
        return [
            'criterion' => $criterion,
            'metrik' => ProductivityScore::METRIK,
            'dipakai' => ScoringCriterion::whereNotNull('metric')
                ->when($criterion, fn ($q) => $q->where('id', '!=', $criterion->id))
                ->pluck('metric')
                ->all(),
        ];
    }

    private function validasi(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('scoring_criteria', 'name')->ignore($id)],
            'metric' => [
                'required',
                Rule::in(array_keys(ProductivityScore::METRIK)),
                Rule::unique('scoring_criteria', 'metric')->ignore($id),
            ],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah dipakai.',
            'in' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'weight.max' => 'Bobot maksimal 100.',
            'max' => ':attribute maksimal :max karakter.',
            'metric.unique' => 'Metrik ini sudah dipakai oleh kriteria lain.',
        ], [
            'name' => 'Nama kriteria',
            'metric' => 'Metrik',
            'weight' => 'Bobot',
            'description' => 'Deskripsi',
        ]);
    }

    private function isi(ScoringCriterion $kriteria, array $data, Request $request): void
    {
        $kriteria->name = $data['name'];
        $kriteria->metric = $data['metric'];
        $kriteria->weight = $data['weight'];
        $kriteria->description = $data['description'] ?? null;
        $kriteria->is_active = $request->boolean('is_active');
    }
}