<?php

namespace App\Services;

use App\Models\CashMutation;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * InvestmentStartDateResolver — menentukan tanggal mulai investasi user,
 * dibutuhkan untuk hitung Annualized ROE (Dashboard, Goals, Performa).
 *
 * ASUMSI REKAYASA: PRD Bab 6.10 menetapkan nilai ini disimpan di tabel
 * configurations (tanggal_deposit_pertama), namun tabel tersebut BELUM
 * dibangun. Sebagai pengganti sementara, diturunkan dari mutasi DEPOSIT
 * MANUAL paling awal (bukan yang otomatis dari Transaction/Dividend,
 * konsisten dengan CashSummaryService::modalDisetor()). WAJIB diganti
 * membaca dari configurations begitu tabel itu dibangun.
 *
 * Diekstrak dari duplikasi di DashboardController, GoalController, dan
 * PerformaController (Rule of Three, buku Bab Konsep DRY).
 */
class InvestmentStartDateResolver
{
    public function resolve(User $user): Carbon
    {
        $firstDeposit = CashMutation::where('user_id', $user->id)
            ->where('tipe', 'DEPOSIT')
            ->whereNull('source_type')
            ->orderBy('tanggal')
            ->first();

        return $firstDeposit ? Carbon::parse($firstDeposit->tanggal) : now();
    }
}