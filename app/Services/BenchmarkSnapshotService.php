<?php

namespace App\Services;

use App\Contracts\PriceSourceInterface;
use App\Enums\ActivityLogLevel;
use App\Models\ActivityLog;
use App\Models\BenchmarkDaily;
use App\Models\User;

/**
 * BenchmarkSnapshotService — mencatat snapshot harian NAV portofolio &
 * IHSG untuk grafik Performa vs IHSG (PRD Bab 6.8, 7.2). Dijalankan
 * oleh Artisan Command murni (tanpa queue), dijadwalkan 18:20 WIB
 * (PRD Bab 5.9), setelah job harga saham (18:00 WIB).
 *
 * ASUMSI REKAYASA: harga IHSG diambil via PriceSourceInterface dengan
 * ticker 'IHSG'. Jika sumber tidak menyediakan harga IHSG (null),
 * snapshot TETAP dicatat memakai nilai TERAKHIR yang diketahui —
 * konsisten filosofi "last known value" PRD Bab 9.2.
 */
class BenchmarkSnapshotService
{
    private const CALC_SCALE = 10;
    private const LOG_CONTEXT = 'BenchmarkSnapshotService';

    public function __construct(
        private readonly PriceSourceInterface $priceSource,
        private readonly PortfolioSummaryService $summaryService,
    ) {
    }

    /**
     * Catat snapshot untuk tanggal tertentu (default hari ini).
     * $ihsgOverride memungkinkan input manual (mis. via CLI --ihsg=),
     * melewati price source — dipakai untuk simulasi data historis
     * sebelum integrasi Google Sheets siap, atau koreksi manual.
     */
    public function recordSnapshot(User $user, ?\DateTimeInterface $date = null, ?string $ihsgOverride = null): BenchmarkDaily
    {
        $tanggal = $date ? $date->format('Y-m-d') : now()->format('Y-m-d');

        $navPortfolio = $this->summaryService->summary($user)['total_equity'];

        $ihsgClose = $ihsgOverride ?? $this->resolveIhsgClose();

        $previous = BenchmarkDaily::where('tanggal', '<', $tanggal)
            ->orderByDesc('tanggal')
            ->first();

        $returnPortfolioPct = $previous
            ? $this->percentageChange($navPortfolio, (string) $previous->nav_portfolio)
            : null;

        $returnIhsgPct = ($previous && $ihsgClose !== null)
            ? $this->percentageChange($ihsgClose, (string) $previous->ihsg_close)
            : null;

        return BenchmarkDaily::updateOrCreate(
            ['tanggal' => $tanggal],
            [
                'ihsg_close' => $ihsgClose ?? ($previous ? (string) $previous->ihsg_close : '0'),
                'nav_portfolio' => bcadd($navPortfolio, '0', 2),
                'return_portfolio_pct' => $returnPortfolioPct,
                'return_ihsg_pct' => $returnIhsgPct,
            ]
        );
    }

    /**
     * Deret waktu kumulatif (% perubahan dari HARI PERTAMA yang
     * tercatat) untuk grafik line Portfolio vs IHSG (PRD Bab 7.2 Tab
     * Portfolio). Dihitung dari nav_portfolio/ihsg_close mentah
     * (bukan akumulasi return_pct harian), supaya tidak menumpuk galat
     * pembulatan compounding.
     *
     * @return array<int, array{tanggal: string, portfolio_pct: string, ihsg_pct: string}>
     */
    public function cumulativeSeries(): array
    {
        $rows = BenchmarkDaily::orderBy('tanggal')->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $baseNav = (string) $rows->first()->nav_portfolio;
        $baseIhsg = (string) $rows->first()->ihsg_close;

        return $rows->map(function (BenchmarkDaily $row) use ($baseNav, $baseIhsg) {
            return [
                'tanggal' => $row->tanggal->format('d/m/Y'),
                'portfolio_pct' => $this->percentageChange((string) $row->nav_portfolio, $baseNav) ?? '0.0000',
                'ihsg_pct' => $this->percentageChange((string) $row->ihsg_close, $baseIhsg) ?? '0.0000',
            ];
        })->toArray();
    }

    private function resolveIhsgClose(): ?string
    {
        $price = $this->priceSource->getPrice('IHSG');

        if ($price === null) {
            ActivityLog::record(
                ActivityLogLevel::WARNING,
                self::LOG_CONTEXT,
                'Harga IHSG tidak ditemukan di price source, memakai last known value'
            );
        }

        return $price;
    }

    private function percentageChange(string $current, string $previous): ?string
    {
        if (bccomp($previous, '0', self::CALC_SCALE) === 0) {
            return null;
        }

        $diff = bcsub($current, $previous, self::CALC_SCALE);

        return bcmul(bcdiv($diff, $previous, self::CALC_SCALE), '100', 4);
    }
}