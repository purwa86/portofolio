<?php

namespace App\Services;

use App\Enums\TransactionAction;
use App\Models\Transaction;
use App\Models\User;

/**
 * TradeStatsService — statistik Tab Trade (PRD Bab 7.2). ASUMSI REKAYASA
 * karena PRD tidak menuliskan rumus persis:
 * - Klasifikasi per SELL: gain>0 = win, gain<0 = loss, gain==0 =
 *   breakeven (dihitung di total_order untuk win_rate, TIDAK masuk
 *   wins/losses).
 * - Profit Factor = sum(wins) / abs(sum(losses)). Jika tidak ada trade
 *   rugi sama sekali, return null (secara matematis infinite),
 *   BUKAN crash atau angka fiktif.
 * - Total Transaksi = SELL saja (PRD eksplisit: "Total Transaksi: tetap
 *   diisi total nilai SELL saja").
 */
class TradeStatsService
{
    private const CALC_SCALE = 10;

    public function __construct(
        private readonly TransactionFifoService $fifoService,
    ) {
    }

    /**
     * @return array{
     *     win_rate: string,
     *     profit_factor: string|null,
     *     total_transaksi: string,
     *     total_order: int,
     *     wins: int,
     *     losses: int,
     *     max_profit: string,
     *     max_loss: string,
     * }
     */
    public function stats(User $user): array
    {
        $sellTransactions = Transaction::where('user_id', $user->id)
            ->where('aksi', TransactionAction::SELL->value)
            ->get();

        $totalOrder = $sellTransactions->count();

        if ($totalOrder === 0) {
            return $this->emptyStats();
        }

        $wins = 0;
        $losses = 0;
        $sumWins = '0';
        $sumLossesMagnitude = '0';
        $maxProfit = null;
        $maxLoss = null;
        $totalTransaksi = '0';

        foreach ($sellTransactions as $trx) {
            $detail = $this->fifoService->realizedGainForTransaction($trx);
            $gain = $detail['realized_gain'] ?? '0';

            $totalTransaksi = bcadd($totalTransaksi, (string) $trx->total_termasuk_fee, self::CALC_SCALE);

            if (bccomp($gain, '0', self::CALC_SCALE) > 0) {
                $wins++;
                $sumWins = bcadd($sumWins, $gain, self::CALC_SCALE);
            } elseif (bccomp($gain, '0', self::CALC_SCALE) < 0) {
                $losses++;
                $sumLossesMagnitude = bcadd($sumLossesMagnitude, bcmul($gain, '-1', self::CALC_SCALE), self::CALC_SCALE);
            }

            if ($maxProfit === null || bccomp($gain, $maxProfit, self::CALC_SCALE) > 0) {
                $maxProfit = $gain;
            }

            if ($maxLoss === null || bccomp($gain, $maxLoss, self::CALC_SCALE) < 0) {
                $maxLoss = $gain;
            }
        }

        $winRate = bcmul(bcdiv((string) $wins, (string) $totalOrder, self::CALC_SCALE), '100', 2);

        $profitFactor = bccomp($sumLossesMagnitude, '0', self::CALC_SCALE) === 0
            ? null
            : bcdiv($sumWins, $sumLossesMagnitude, 2);

        return [
            'win_rate' => $winRate,
            'profit_factor' => $profitFactor,
            'total_transaksi' => bcadd($totalTransaksi, '0', 2),
            'total_order' => $totalOrder,
            'wins' => $wins,
            'losses' => $losses,
            'max_profit' => bcadd($maxProfit ?? '0', '0', 2),
            'max_loss' => bcadd($maxLoss ?? '0', '0', 2),
        ];
    }

    private function emptyStats(): array
    {
        return [
            'win_rate' => '0.00',
            'profit_factor' => null,
            'total_transaksi' => '0.00',
            'total_order' => 0,
            'wins' => 0,
            'losses' => 0,
            'max_profit' => '0.00',
            'max_loss' => '0.00',
        ];
    }
}