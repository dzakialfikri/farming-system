<?php

namespace App\Support;

use App\Models\GoldDeposit;
use App\Models\GoldSale;

class GoldBalance
{
    /**
     * Saldo gold per game.
     * $supervisorId null = semua supervisor (untuk Owner).
     * $excludeSaleId dipakai saat mengedit penjualan, supaya penjualan itu tidak dihitung dua kali.
     */
    public static function saldoPerGame(?int $supervisorId = null, ?int $excludeSaleId = null): array
    {
        $setoran = GoldDeposit::when($supervisorId, function ($query) use ($supervisorId) {
                $query->where('recorded_by', $supervisorId);
            })
            ->selectRaw('game_id, SUM(gold_amount) as total')
            ->groupBy('game_id')
            ->pluck('total', 'game_id');

        $terjual = GoldSale::when($supervisorId, function ($query) use ($supervisorId) {
                $query->where('sold_by', $supervisorId);
            })
            ->when($excludeSaleId, function ($query) use ($excludeSaleId) {
                $query->where('id', '!=', $excludeSaleId);
            })
            ->selectRaw('game_id, SUM(gold_amount) as total')
            ->groupBy('game_id')
            ->pluck('total', 'game_id');

        $hasil = [];

        foreach ($setoran->keys()->merge($terjual->keys())->unique() as $gameId) {
            $totalSetoran = (int) ($setoran[$gameId] ?? 0);
            $totalTerjual = (int) ($terjual[$gameId] ?? 0);

            $hasil[$gameId] = [
                'setoran' => $totalSetoran,
                'terjual' => $totalTerjual,
                'saldo' => $totalSetoran - $totalTerjual,
            ];
        }

        return $hasil;
    }

    public static function saldoGame(int $supervisorId, int $gameId, ?int $excludeSaleId = null): int
    {
        return self::saldoPerGame($supervisorId, $excludeSaleId)[$gameId]['saldo'] ?? 0;
    }
}