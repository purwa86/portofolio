<?php

namespace App\Services;

use App\Models\Dividend;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * ROECalculationService — 3 formula ROE & breakdown equity (PRD Bab 7.2, 5.4).
 *
 * PENTING: rumus di service ini adalah ASUMSI REKAYASA karena PRD tidak
 * menuliskan rumus matematis persis (lihat komentar di masing-masing method).
 * Wajib divalidasi ulang terhadap output versi GAS asli sebelum go-live
 * (PRD Bab 9.3 & 12).
 */
class ROECalculationService
{
    private const CALC_SCALE = 10;

    public function __construct(
        private readonly TransactionFifoService $fifoService,
        private readonly CashSummaryService $cashSummaryService,
        private readonly PortfolioValuationService $portfolioValuationService,
    ) {
    }

    /**
     * @return array{
     *     modal_disetor: string,
     *     saldo_kas: string,
     *     total_market_value: string,
     *     total_invested: string,
     *     unrealized_pnl: string,
     *     realized_pnl: string,
     *     total_dividend: string,
     *     total_equity: string,
     *     roe_simple: string,
     *     roe_total_return: string,
     *     roe_annualized: string,
     * }
     */
    public function calculate(User $user, \DateTimeInterface $tanggalMulai): array
    {
        $modalDisetor = $this->cashSummaryService->modalDisetor($user);
        $saldoKas = $this->cashSummaryService->saldoKasTerkini($user);

        $valuation = $this->portfolioValuationService->valuate();
        $totalMarketValue = $valuation['total_market_value'];
        $totalInvested = $valuation['total_invested'];
        $unrealizedPnl = $valuation['unrealized_pnl'];

        $realizedPnl = $this->calculateTotalRealizedGain();

        $totalDividend = (string) Dividend::where('user_id', $user->id)->sum('total_diterima');

        $totalEquity = bcadd($totalMarketValue, $saldoKas, self::CALC_SCALE);

        $roeSimple = $this->percentageOf($unrealizedPnl, $modalDisetor);

        $totalReturnValue = bcadd(
            bcadd($unrealizedPnl, $realizedPnl, self::CALC_SCALE),
            $totalDividend,
            self::CALC_SCALE
        );
        $roeTotalReturn = $this->percentageOf($totalReturnValue, $modalDisetor);

        $roeAnnualized = $this->calculateAnnualizedRoe(
            $totalEquity,
            $modalDisetor,
            $tanggalMulai,
            $roeTotalReturn
        );

        return [
            'modal_disetor' => bcadd($modalDisetor, '0', 2),
            'saldo_kas' => bcadd($saldoKas, '0', 2),
            'total_market_value' => bcadd($totalMarketValue, '0', 2),
            'total_invested' => bcadd($totalInvested, '0', 2),
            'unrealized_pnl' => bcadd($unrealizedPnl, '0', 2),
            'realized_pnl' => bcadd($realizedPnl, '0', 2),
            'total_dividend' => bcadd($totalDividend, '0', 2),
            'total_equity' => bcadd($totalEquity, '0', 2),
            'roe_simple' => $roeSimple,
            'roe_total_return' => $roeTotalReturn,
            'roe_annualized' => $roeAnnualized,
        ];
    }

    /**
     * Akumulasi realized gain dari seluruh stock, memakai
     * TransactionFifoService yang sudah teruji (DRY — tidak menulis
     * ulang logic replay di sini).
     */
    private function calculateTotalRealizedGain(): string
    {
        $total = '0';

        foreach (Stock::all() as $stock) {
            $gain = $this->fifoService->calculateRealizedGain($stock->id);
            $total = bcadd($total, $gain, self::CALC_SCALE);
        }

        return $total;
    }

    private function percentageOf(string $value, string $base): string
    {
        if (bccomp($base, '0', self::CALC_SCALE) === 0) {
            return '0.00';
        }

        return bcmul(bcdiv($value, $base, self::CALC_SCALE), '100', 2);
    }

    /**
     * CAGR = ((Total Equity / Modal Disetor) ^ (365/hari) - 1) * 100
     *
     * ASUMSI REKAYASA (belum divalidasi terhadap versi GAS, PRD Bab 9.3):
     * - Kalau modal disetor <= 0, tidak ada basis perhitungan, return 0.
     * - Kalau durasi < cagr_min_days_for_annualization, annualisasi tidak
     *   reliable (pembagi hari terlalu kecil), fallback ke roe_total_return
     *   yang sudah dihitung tanpa ekstrapolasi.
     * - Hasil akhir di-clamp ke rentang config cagr_min/max_percentage
     *   supaya angka absurd akibat periode pendek tidak lolos ke tampilan.
     * - Operasi pangkat pecahan memakai float PHP native (bukan BCMath,
     *   yang tidak mendukung eksponen pecahan) — pengecualian yang
     *   disengaja hanya untuk rasio tampilan ini, bukan nilai uang tersimpan.
     */
    private function calculateAnnualizedRoe(
        string $totalEquity,
        string $modalDisetor,
        \DateTimeInterface $tanggalMulai,
        string $fallbackRoeTotalReturn
    ): string {
        if (bccomp($modalDisetor, '0', self::CALC_SCALE) <= 0) {
            return '0.00';
        }

        $days = Carbon::instance(Carbon::parse($tanggalMulai))->diffInDays(now());

        $minDays = (int) config('investtrack.cagr_min_days_for_annualization', 7);

        if ($days < $minDays) {
            return $fallbackRoeTotalReturn;
        }

        $ratio = (float) $totalEquity / (float) $modalDisetor;

        $cagr = $ratio <= 0
            ? -100.0
            : (($ratio ** (365 / $days)) - 1) * 100;

        $max = (float) config('investtrack.cagr_max_percentage', 100.0);
        $min = (float) config('investtrack.cagr_min_percentage', -90.0);

        $cagr = max($min, min($max, $cagr));

        return number_format($cagr, 2, '.', '');
    }
}