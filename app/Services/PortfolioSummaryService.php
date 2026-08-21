<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * PortfolioSummaryService — agregasi 6 angka summary card Dashboard
 * (PRD Bab 5.4, 7.1), di-cache 5 menit sesuai adaptasi shared hosting
 * tanpa Redis (PRD Bab 5.9): driver database/file, invalidasi manual
 * lewat Cache::forget() dengan key eksplisit (bukan Cache Tags).
 */
class PortfolioSummaryService
{
    private const CALC_SCALE = 10;
    private const CACHE_TTL_MINUTES = 5;

    public function __construct(
        private readonly CashSummaryService $cashSummaryService,
        private readonly PortfolioValuationService $portfolioValuationService,
    ) {
    }

    /**
     * @return array{
     *     total_equity: string,
     *     modal_bersih: string,
     *     unrealized_pnl: string,
     *     pnl_percentage: string,
     *     total_invested: string,
     *     saldo_kas: string,
     * }
     */
    public function summary(User $user): array
    {
        return Cache::remember(
            $this->cacheKey($user),
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            fn () => $this->calculate($user)
        );
    }

    /**
     * Pembentukan cache key dipusatkan di sini (hindari magic string
     * tersebar, buku Bab Magic String) — dipanggil sama persis saat
     * simpan (summary()) maupun saat hapus (forgetCache()).
     */
    public function cacheKey(User $user): string
    {
        return "portfolio_summary:user:{$user->id}";
    }

    /**
     * Dipanggil oleh Model Observer (Transaction, CashMutation,
     * StockPrice) setiap kali data terkait berubah — PRD Bab 5.9.
     */
    public function forgetCache(User $user): void
    {
        Cache::forget($this->cacheKey($user));
    }

    private function calculate(User $user): array
    {
        $modalBersih = $this->cashSummaryService->modalDisetor($user);
        $saldoKas = $this->cashSummaryService->saldoKasTerkini($user);

        $valuation = $this->portfolioValuationService->valuate();

        $totalEquity = bcadd($valuation['total_market_value'], $saldoKas, self::CALC_SCALE);

        $pnlPercentage = $this->percentageOf(
            $valuation['unrealized_pnl'],
            $valuation['total_invested']
        );

        return [
            'total_equity' => bcadd($totalEquity, '0', 2),
            'modal_bersih' => bcadd($modalBersih, '0', 2),
            'unrealized_pnl' => bcadd($valuation['unrealized_pnl'], '0', 2),
            'pnl_percentage' => $pnlPercentage,
            'total_invested' => bcadd($valuation['total_invested'], '0', 2),
            'saldo_kas' => bcadd($saldoKas, '0', 2),
        ];
    }

    private function percentageOf(string $value, string $base): string
    {
        if (bccomp($base, '0', self::CALC_SCALE) === 0) {
            return '0.00';
        }

        return bcmul(bcdiv($value, $base, self::CALC_SCALE), '100', 2);
    }
}