<?php

namespace App\Services;

use App\Models\CashMutation;
use App\Models\User;

/**
 * CashSummaryService — domain arus kas murni (modal disetor & saldo kas).
 *
 * PRINSIP AKUNTANSI (dikoreksi setelah temuan user — Modal Bersih sempat
 * ikut turun mengikuti Saldo Kas, yang salah secara konsep):
 * - Modal Disetor (contributed capital) HANYA mencerminkan uang yang
 *   benar-benar keluar/masuk dari SAKU USER lewat Deposit/Withdraw manual
 *   di halaman Kas. Modal Disetor TIDAK BOLEH berubah akibat membeli
 *   saham, menjual saham, atau menerima dividen.
 * - Saldo Kas SEBALIKNYA mencerminkan seluruh pergerakan uang tunai,
 *   termasuk yang dipicu otomatis oleh Transaction (BUY/SELL) dan
 *   Dividend, karena itu benar-benar uang tunai yang berpindah tangan.
 */
class CashSummaryService
{
    private const CALC_SCALE = 10;

    public function modalDisetor(User $user): string
    {
        $deposit = (string) CashMutation::where('user_id', $user->id)
            ->whereNull('source_type')
            ->deposit()
            ->sum('jumlah');

        $withdraw = (string) CashMutation::where('user_id', $user->id)
            ->whereNull('source_type')
            ->withdraw()
            ->sum('jumlah');

        $net = bcsub($deposit, $withdraw, self::CALC_SCALE);

        return bcadd($net, '0', 2);
    }

    public function saldoKasTerkini(User $user): string
    {
        $latest = CashMutation::where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        return $latest ? (string) $latest->saldo_kumulatif : '0';
    }

    /**
     * Breakdown jumlah & total deposit/withdraw MANUAL (source_type null)
     * untuk summary card halaman Kas (PRD Bab 7.4: "Total Deposit 7x
     * setor", "Total Withdraw 0x tarik"). Mutasi otomatis dari
     * Transaction/Dividend sengaja dikecualikan, konsisten dengan
     * modalDisetor().
     *
     * @return array{deposit_count: int, deposit_total: string, withdraw_count: int, withdraw_total: string}
     */
    public function depositWithdrawBreakdown(User $user): array
    {
        $depositCount = CashMutation::where('user_id', $user->id)
            ->whereNull('source_type')
            ->deposit()
            ->count();

        $depositTotal = (string) CashMutation::where('user_id', $user->id)
            ->whereNull('source_type')
            ->deposit()
            ->sum('jumlah');

        $withdrawCount = CashMutation::where('user_id', $user->id)
            ->whereNull('source_type')
            ->withdraw()
            ->count();

        $withdrawTotal = (string) CashMutation::where('user_id', $user->id)
            ->whereNull('source_type')
            ->withdraw()
            ->sum('jumlah');

        return [
            'deposit_count' => $depositCount,
            'deposit_total' => bcadd($depositTotal, '0', 2),
            'withdraw_count' => $withdrawCount,
            'withdraw_total' => bcadd($withdrawTotal, '0', 2),
        ];
    }
}