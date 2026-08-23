<?php

namespace App\Services;

use App\Models\CashMutation;
use App\Models\Configuration;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * InvestmentStartDateResolver — menentukan tanggal mulai investasi user,
 * dibutuhkan untuk hitung Annualized ROE (Dashboard, Goals, Performa).
 *
 * PRIORITAS (PRD Bab 6.10):
 * 1. Nilai eksplisit di tabel configurations (key: tanggal_deposit_pertama)
 *    — override manual, dibaca lebih dulu jika ada.
 * 2. Fallback: mutasi DEPOSIT MANUAL paling awal (source_type null),
 *    konsisten dengan CashSummaryService::modalDisetor().
 * 3. Fallback terakhir: hari ini (kalau user belum punya deposit sama
 *    sekali).
 */
class InvestmentStartDateResolver
{
    public const CONFIG_KEY = 'tanggal_deposit_pertama';

    public function resolve(User $user): Carbon
    {
        $configValue = Configuration::getValue(self::CONFIG_KEY);

        if ($configValue !== null) {
            return Carbon::parse($configValue);
        }

        $firstDeposit = CashMutation::where('user_id', $user->id)
            ->where('tipe', 'DEPOSIT')
            ->whereNull('source_type')
            ->orderBy('tanggal')
            ->first();

        return $firstDeposit ? Carbon::parse($firstDeposit->tanggal) : now();
    }
}