<?php

namespace App\Http\Controllers;

use App\Models\BonusRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BonusRuleController extends Controller
{
    public function index()
    {
        return view('bonusrules.index', [
            'aturan' => BonusRule::orderByDesc('is_active')->orderByDesc('min_score')->get(),
        ]);
    }

    public function create()
    {
        return view('bonusrules.form', ['rule' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $aturan = new BonusRule();
        $this->isi($aturan, $data, $request);
        $aturan->save();

        return redirect()->route('bonusrules.index')
            ->with('success', 'Aturan bonus berhasil ditambahkan.');
    }

    public function edit(BonusRule $rule)
    {
        return view('bonusrules.form', ['rule' => $rule]);
    }

    public function update(Request $request, BonusRule $rule): RedirectResponse
    {
        $data = $this->validasi($request);
        $this->isi($rule, $data, $request);
        $rule->save();

        return redirect()->route('bonusrules.index')
            ->with('success', 'Aturan bonus berhasil diperbarui.');
    }

    public function toggle(BonusRule $rule): RedirectResponse
    {
        $rule->is_active = ! $rule->is_active;
        $rule->save();

        return back()->with('success', $rule->is_active
            ? 'Aturan ' . $rule->name . ' diaktifkan.'
            : 'Aturan ' . $rule->name . ' dinonaktifkan.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'min_score' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'bonus_amount' => ['nullable', 'integer', 'min:0', 'max:99999999999'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'between' => ':attribute harus di antara :min dan :max.',
            'decimal' => ':attribute maksimal 2 angka desimal.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute tidak boleh kurang dari :min.',
            'max' => ':attribute terlalu panjang atau terlalu besar.',
        ], [
            'name' => 'Nama tingkat',
            'min_score' => 'Skor minimal',
            'bonus_amount' => 'Nominal bonus',
            'description' => 'Deskripsi',
        ]);
    }

    private function isi(BonusRule $aturan, array $data, Request $request): void
    {
        $aturan->name = $data['name'];
        $aturan->min_score = $data['min_score'];
        $aturan->bonus_amount = $data['bonus_amount'] ?? null;
        $aturan->description = $data['description'] ?? null;
        $aturan->is_active = $request->boolean('is_active');
    }
}