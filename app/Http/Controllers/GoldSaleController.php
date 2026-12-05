<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GoldRate;
use App\Models\GoldSale;
use App\Support\GoldBalance;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GoldSaleController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'game_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['belum_dibayar', 'lunas'])],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->subDays(29);
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();

        $query = GoldSale::where('sold_by', auth()->id())
            ->whereBetween('sold_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->when($request->filled('game_id'), function ($q) use ($request) {
                $q->where('game_id', (int) $request->game_id);
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('payment_status', $request->status);
            });

        $totalGold = (clone $query)->sum('gold_amount');
        $totalNilai = (clone $query)->sum('total_price');
        $belumDibayar = (clone $query)->where('payment_status', 'belum_dibayar')->sum('total_price');

        $sales = $query->orderByDesc('sold_at')->orderByDesc('id')->limit(200)->get();

        return view('sales.index', [
            'sales' => $sales,
            'games' => Game::orderBy('name')->pluck('name', 'id'),
            'saldo' => GoldBalance::saldoPerGame(auth()->id()),
            'totalGold' => $totalGold,
            'totalNilai' => $totalNilai,
            'belumDibayar' => $belumDibayar,
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ]);
    }

    public function create()
    {
        return view('sales.create', $this->dataForm() + ['sale' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, null);
        $this->pastikanSaldoCukup(auth()->id(), (int) $data['game_id'], (int) $data['gold_amount'], null);

        $sale = new GoldSale();
        $sale->game_id = $data['game_id'];
        $sale->sold_by = auth()->id();
        $this->isi($sale, $data);

        if ($request->hasFile('proof')) {
            $sale->proof_path = $request->file('proof')->store('sales', 'local');
        }

        $sale->save();

        return redirect()->route('sales.index')
            ->with('success', 'Penjualan gold berhasil dicatat.');
    }

    public function edit(GoldSale $sale)
    {
        $this->pastikanMilikSaya($sale);

        return view('sales.edit', $this->dataForm($sale) + ['sale' => $sale]);
    }

    public function update(Request $request, GoldSale $sale): RedirectResponse
    {
        $this->pastikanMilikSaya($sale);

        $data = $this->validasi($request, $sale);
        $this->pastikanSaldoCukup(auth()->id(), (int) $sale->game_id, (int) $data['gold_amount'], $sale->id);

        $this->isi($sale, $data);

        if ($request->hasFile('proof')) {
            if ($sale->proof_path) {
                Storage::disk('local')->delete($sale->proof_path);
            }
            $sale->proof_path = $request->file('proof')->store('sales', 'local');
        }

        $sale->save();

        return redirect()->route('sales.index')
            ->with('success', 'Penjualan gold berhasil diperbarui.');
    }

    public function markPaid(GoldSale $sale): RedirectResponse
    {
        $this->pastikanMilikSaya($sale);

        if ($sale->payment_status === 'lunas') {
            return back()->with('error', 'Penjualan ini sudah berstatus lunas.');
        }

        $sale->payment_status = 'lunas';
        $sale->save();

        return back()->with('success', 'Penjualan ke ' . $sale->buyer_name . ' ditandai lunas.');
    }

    public function proof(GoldSale $sale)
    {
        $user = auth()->user();

        abort_unless($user->role === 'owner' || $sale->sold_by === $user->id, 403);
        abort_unless($sale->proof_path && Storage::disk('local')->exists($sale->proof_path), 404);

        return response()->file(Storage::disk('local')->path($sale->proof_path));
    }

    private function pastikanMilikSaya(GoldSale $sale): void
    {
        abort_unless($sale->sold_by === auth()->id(), 404);
    }

    private function dataForm(?GoldSale $sale = null): array
    {
        $games = Game::where('is_active', true)->orderBy('name')->get();
        $hariIni = now()->toDateString();

        $rateSaatIni = [];
        foreach ($games as $game) {
            $rateSaatIni[$game->id] = GoldRate::where('game_id', $game->id)
                ->where('effective_date', '<=', $hariIni)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->first();
        }

        return [
            'games' => $games,
            'allGames' => Game::pluck('name', 'id'),
            'rateSaatIni' => $rateSaatIni,
            'saldo' => GoldBalance::saldoPerGame(auth()->id(), $sale?->id),
        ];
    }

    private function validasi(Request $request, ?GoldSale $sale): array
    {
        $aturan = [
            'buyer_name' => ['required', 'string', 'max:100'],
            'gold_amount' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'unit_gold' => ['required', 'integer', 'min:1', 'max:1000000'],
            'price' => ['required', 'integer', 'min:1', 'max:99999999'],
            'sold_at' => ['required', 'date', 'before_or_equal:now'],
            'payment_status' => ['required', Rule::in(['belum_dibayar', 'lunas'])],
            'proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        if (! $sale) {
            $aturan['game_id'] = ['required', Rule::exists('games', 'id')->where('is_active', true)];
        }

        return $request->validate($aturan, [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute terlalu besar.',
            'date' => 'Format :attribute tidak valid.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
            'in' => ':attribute tidak valid.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat JPG, PNG, atau WEBP.',
            'uploaded' => 'Unggahan gagal. Ukuran file mungkin terlalu besar.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'buyer_name.max' => 'Nama pembeli maksimal 100 karakter.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ], [
            'game_id' => 'Game',
            'buyer_name' => 'Nama pembeli',
            'gold_amount' => 'Jumlah gold',
            'unit_gold' => 'Satuan gold',
            'price' => 'Harga',
            'sold_at' => 'Waktu penjualan',
            'payment_status' => 'Status bayar',
            'proof' => 'Bukti',
            'notes' => 'Catatan',
        ]);
    }

    private function pastikanSaldoCukup(int $supervisorId, int $gameId, int $jumlah, ?int $excludeSaleId): void
    {
        $saldo = GoldBalance::saldoGame($supervisorId, $gameId, $excludeSaleId);

        if ($jumlah > $saldo) {
            throw ValidationException::withMessages([
                'gold_amount' => 'Jumlah gold melebihi saldo tersedia (' . number_format($saldo, 0, ',', '.') . ' gold).',
            ]);
        }
    }

    private function isi(GoldSale $sale, array $data): void
    {
        $gold = (int) $data['gold_amount'];
        $unit = (int) $data['unit_gold'];
        $harga = (int) $data['price'];

        $sale->buyer_name = $data['buyer_name'];
        $sale->gold_amount = $gold;
        $sale->unit_gold = $unit;
        $sale->price = $harga;
        // Total dihitung di server, dibulatkan ke rupiah terdekat
        $sale->total_price = intdiv(($gold * $harga) + intdiv($unit, 2), $unit);
        $sale->sold_at = Carbon::parse($data['sold_at'])->format('Y-m-d H:i:s');
        $sale->payment_status = $data['payment_status'];
        $sale->notes = $data['notes'] ?? null;
    }
}