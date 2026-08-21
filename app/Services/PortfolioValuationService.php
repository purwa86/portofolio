<?php

namespace App\Services;

use App\Models\Stock;

/**
 * PortfolioValuationService — domain valuasi portofolio saat ini
 * (market value, invested, unrealized P&L). Diekstrak dari
 * ROECalculationService supaya bisa dipakai ulang tanpa duplikasi (DRY).
 */
class PortfolioValuationService
{
    private const CALC_SCALE = 10;

    /**
     * @return array{total_market_value: string, total_invested: string, unrealized_pnl: string}
     */
    public function valuate(): array
    {
        $stocks = Stock::with(['portfolio', 'stockPrice'])->get();

        $totalMarketValue = '0';
        $totalInvested = '0';

        foreach ($stocks as $stock) {
            if (! $stock->portfolio || bccomp((string) $stock->portfolio->lot, '0', self::CALC_SCALE) === 0) {
                continue;
            }

            $harga = $stock->stockPrice ? (string) $stock->stockPrice->harga : '0';
            $lot = (string) $stock->portfolio->lot;
            $multiplier = (string) $stock->kategori->lembarPerLot();

            $marketValue = bcmul(bcmul($lot, $harga, self::CALC_SCALE), $multiplier, self::CALC_SCALE);

            $totalMarketValue = bcadd($totalMarketValue, $marketValue, self::CALC_SCALE);
            $totalInvested = bcadd($totalInvested, (string) $stock->portfolio->total_invested, self::CALC_SCALE);
        }

        $unrealizedPnl = bcsub($totalMarketValue, $totalInvested, self::CALC_SCALE);

        return [
            'total_market_value' => $totalMarketValue,
            'total_invested' => $totalInvested,
            'unrealized_pnl' => $unrealizedPnl,
        ];
    }

    /**
     * Breakdown per-stock untuk daftar "Portofolio Saham" di Dashboard
     * (PRD Bab 7.1). Mendukung 3 mode sorting sesuai PRD: P&L%, Invested,
     * A-Z. CATATAN TEKNIS: method ini punya loop yang mirip valuate(),
     * sengaja TIDAK di-unifikasi saat ini untuk menghindari risiko regresi
     * presisi pada ROECalculationService/PortfolioSummaryService yang
     * sudah teruji — dicatat sebagai technical debt DRY untuk nanti.
     *
     * @return array<int, array{stock: Stock, lot: string, avg_price: string, harga_sekarang: string, market_value: string, invested: string, pnl: string, pnl_percentage: string}>
     */
    public function holdings(string $sortBy = 'pnl_percentage'): array
    {
        $stocks = Stock::with(['portfolio', 'stockPrice'])->get();

        $holdings = [];

        foreach ($stocks as $stock) {
            if (! $stock->portfolio || bccomp((string) $stock->portfolio->lot, '0', self::CALC_SCALE) === 0) {
                continue;
            }

            $harga = $stock->stockPrice ? (string) $stock->stockPrice->harga : '0';
            $lot = (string) $stock->portfolio->lot;
            $avgPrice = (string) $stock->portfolio->avg_price;
            $multiplier = (string) $stock->kategori->lembarPerLot();
            $invested = (string) $stock->portfolio->total_invested;

            $marketValue = bcmul(bcmul($lot, $harga, self::CALC_SCALE), $multiplier, self::CALC_SCALE);
            $pnl = bcsub($marketValue, $invested, self::CALC_SCALE);

            $pnlPercentage = bccomp($invested, '0', self::CALC_SCALE) === 0
                ? '0.00'
                : bcmul(bcdiv($pnl, $invested, self::CALC_SCALE), '100', 2);

            $holdings[] = [
                'stock' => $stock,
                'lot' => bcadd($lot, '0', 4),
                'avg_price' => bcadd($avgPrice, '0', 2),
                'harga_sekarang' => bcadd($harga, '0', 2),
                'market_value' => bcadd($marketValue, '0', 2),
                'invested' => bcadd($invested, '0', 2),
                'pnl' => bcadd($pnl, '0', 2),
                'pnl_percentage' => $pnlPercentage,
            ];
        }

        return match ($sortBy) {
            'invested' => $this->sortByNumericKeyDesc($holdings, 'invested'),
            'ticker' => $this->sortByTicker($holdings),
            default => $this->sortByNumericKeyDesc($holdings, 'pnl_percentage'),
        };
    }

    /**
     * @param array<int, array<string, mixed>> $holdings
     * @return array<int, array<string, mixed>>
     */
    private function sortByNumericKeyDesc(array $holdings, string $key): array
    {
        usort($holdings, fn ($a, $b) => bccomp($b[$key], $a[$key], self::CALC_SCALE));

        return $holdings;
    }

    /**
     * @param array<int, array<string, mixed>> $holdings
     * @return array<int, array<string, mixed>>
     */
    private function sortByTicker(array $holdings): array
    {
        usort($holdings, fn ($a, $b) => strcmp($a['stock']->ticker, $b['stock']->ticker));

        return $holdings;
    }
}