<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Game;
use App\Models\GoldDeposit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class GoldDepositController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'farmer_id' => ['nullable', 'integer'],
            'game_id' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $farmers = $this->timFarmer()->pluck('name', 'id');

        $dari = $request->filled('dari')
            ? Carbon::parse($request->dari)->toDateString()
            : now()->subDays(29)->toDateString();
        $sampai = $request->filled('sampai')
            ? Carbon::parse($request->sampai)->toDateString()
            : now()->toDateString();

        $query = GoldDeposit::whereIn('farmer_id', $farmers->keys())
            ->whereBetween('deposit_date', [$dari, $sampai])
            ->when($request->filled('farmer_id'), function ($q) use ($request) {
                $q->where('farmer_id', (int) $request->farmer_id);
            })
            ->when($request->filled('game_id'), function ($q) use ($request) {
                $q->where('game_id', (int) $request->game_id);
            });

        $total = (clone $query)->sum('gold_amount');
        $jumlahCatatan = (clone $query)->count();
        $perGame = (clone $query)
            ->selectRaw('game_id, SUM(gold_amount) as total')
            ->groupBy('game_id')
            ->pluck('total', 'game_id');

        $deposits = $query
            ->orderByDesc('deposit_date')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return view('deposits.index', [
            'deposits' => $deposits,
            'farmers' => $farmers,
            'games' => Game::orderBy('name')->pluck('name', 'id'),
            'characters' => Character::pluck('name', 'id'),
            'total' => $total,
            'jumlahCatatan' => $jumlahCatatan,
            'perGame' => $perGame,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    public function create()
    {
        return view('deposits.create', $this->dataForm() + ['deposit' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $deposit = new GoldDeposit();
        $deposit->recorded_by = auth()->id();
        $this->isi($deposit, $data);
        $deposit->proof_path = $request->file('proof')->store('deposits', 'local');
        $deposit->save();

        return redirect()->route('deposits.index')
            ->with('success', 'Setoran gold berhasil dicatat.');
    }

    public function edit(GoldDeposit $deposit)
    {
        $this->pastikanTimSaya($deposit);

        return view('deposits.edit', $this->dataForm($deposit) + ['deposit' => $deposit]);
    }

    public function update(Request $request, GoldDeposit $deposit): RedirectResponse
    {
        $this->pastikanTimSaya($deposit);

        $data = $this->validasi($request, $deposit);
        $this->isi($deposit, $data);

        if ($request->hasFile('proof')) {
            if ($deposit->proof_path) {
                Storage::disk('local')->delete($deposit->proof_path);
            }
            $deposit->proof_path = $request->file('proof')->store('deposits', 'local');
        }

        $deposit->save();

        return redirect()->route('deposits.index')
            ->with('success', 'Catatan setoran berhasil diperbarui.');
    }

    public function proof(GoldDeposit $deposit)
    {
        $user = auth()->user();

        $boleh = $user->role === 'owner'
            || $deposit->recorded_by === $user->id
            || ($user->role === 'supervisor'
                && User::where('id', $deposit->farmer_id)->where('supervisor_id', $user->id)->exists());

        abort_unless($boleh, 403);
        abort_unless($deposit->proof_path && Storage::disk('local')->exists($deposit->proof_path), 404);

        return response()->file(Storage::disk('local')->path($deposit->proof_path));
    }

    private function timFarmer()
    {
        return User::where('role', 'farmer')
            ->where('supervisor_id', auth()->id())
            ->orderBy('name');
    }

    private function pastikanTimSaya(GoldDeposit $deposit): void
    {
        abort_unless($this->timFarmer()->where('id', $deposit->farmer_id)->exists(), 404);
    }

    private function dataForm(?GoldDeposit $deposit = null): array
    {
        $games = Game::where(function ($q) use ($deposit) {
                $q->where('is_active', true);
                if ($deposit) {
                    $q->orWhere('id', $deposit->game_id);
                }
            })
            ->orderBy('name')
            ->get();

        $farmers = $this->timFarmer()
            ->where(function ($q) use ($deposit) {
                $q->where('is_active', true);
                if ($deposit) {
                    $q->orWhere('id', $deposit->farmer_id);
                }
            })
            ->get();

        $characters = Character::where(function ($q) use ($deposit) {
                $q->where('is_active', true);
                if ($deposit && $deposit->character_id) {
                    $q->orWhere('id', $deposit->character_id);
                }
            })
            ->orderBy('name')
            ->get();

        return compact('games', 'farmers', 'characters');
    }

    private function validasi(Request $request, ?GoldDeposit $deposit = null): array
    {
        $gameSaatIni = $deposit?->game_id;
        $farmerSaatIni = $deposit?->farmer_id;

        return $request->validate([
            'game_id' => [
                'required',
                Rule::exists('games', 'id')->where(function ($q) use ($gameSaatIni) {
                    $q->where(function ($w) use ($gameSaatIni) {
                        $w->where('is_active', true);
                        if ($gameSaatIni) {
                            $w->orWhere('id', $gameSaatIni);
                        }
                    });
                }),
            ],
            'farmer_id' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('role', 'farmer')
                    ->where('supervisor_id', auth()->id())
                    ->where(function ($q) use ($farmerSaatIni) {
                        $q->where(function ($w) use ($farmerSaatIni) {
                            $w->where('is_active', true);
                            if ($farmerSaatIni) {
                                $w->orWhere('id', $farmerSaatIni);
                            }
                        });
                    }),
            ],
            'character_id' => [
                'nullable',
                Rule::exists('characters', 'id')->where('game_id', $request->game_id),
            ],
            'gold_amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'deposit_date' => ['required', 'date', 'before_or_equal:today'],
            'proof' => [$deposit ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute terlalu besar.',
            'date' => 'Format :attribute tidak valid.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat JPG, PNG, atau WEBP.',
            'uploaded' => 'Unggahan gagal. Ukuran file mungkin terlalu besar.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
            'character_id.exists' => 'Karakter tidak sesuai dengan game yang dipilih.',
        ], [
            'game_id' => 'Game',
            'farmer_id' => 'Farmer',
            'character_id' => 'Karakter',
            'gold_amount' => 'Jumlah gold',
            'deposit_date' => 'Tanggal setoran',
            'proof' => 'Bukti Money Log',
            'notes' => 'Catatan',
        ]);
    }

    private function isi(GoldDeposit $deposit, array $data): void
    {
        $deposit->game_id = $data['game_id'];
        $deposit->farmer_id = $data['farmer_id'];
        $deposit->character_id = $data['character_id'] ?? null;
        $deposit->gold_amount = $data['gold_amount'];
        $deposit->deposit_date = $data['deposit_date'];
        $deposit->notes = $data['notes'] ?? null;
    }
}