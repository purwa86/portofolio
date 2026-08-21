<?php

namespace App\Services;

use App\Models\Dividend;
use App\Models\User;

/**
 * DividendSummaryService — agregasi 4 angka summary Dividen (PRD Bab 7.3).
 *
 * ASUMSI REKAYASA (PRD tidak menuliskan rumus persis):
 * - growth_percentage: jika tahun lalu 0 tapi tahun ini >0, dianggap
 *   pertumbuhan 100% (bukan infinity/error).
 * - rata_rata_per_bulan: dibagi bulan BERJALAN tahun ini (bukan 12
 *   konstan), agar tidak diencerkan di awal tahun.
 * - saham_aktif_count: distinct stock yang PERNAH menerima dividen
 *   (all-time), bukan dibatasi tahun berjalan.
 * - yearlyBreakdown(): growth% per tahun DIBANDINGKAN tahun sebelumnya
 *   dalam rangkaian data (bukan terhadap tahun_ini seperti summary()),
 *   dipakai untuk garis growth di grafik bar+line (PRD Bab 7.3).
 */
class DividendSummaryService
{
    private const CALC_SCALE = 10;

    public function summary(User $user): array
    {
        $totalAllTime = (string) Dividend::where('user_id', $user->id)->sum('total_diterima');

        $currentYear = now()->year;
        $lastYear = $currentYear - 1;

        $totalTahunIni = (string) Dividend::where('user_id', $user->id)
            ->whereYear('tanggal', $currentYear)
            ->sum('total_diterima');

        $totalTahunLalu = (string) Dividend::where('user_id', $user->id)
            ->whereYear('tanggal', $lastYear)
            ->sum('total_diterima');

        $monthsElapsed = now()->month;
        $rataRataPerBulan = bcdiv($totalTahunIni, (string) $monthsElapsed, 2);

        $sahamAktifCount = Dividend::where('user_id', $user->id)
            ->distinct('stock_id')
            ->count('stock_id');

        return [
            'total_all_time' => bcadd($totalAllTime, '0', 2),
            'total_tahun_ini' => bcadd($totalTahunIni, '0', 2),
            'growth_percentage' => $this->percentageGrowth($totalTahunIni, $totalTahunLalu),
            'rata_rata_per_bulan' => $rataRataPerBulan,
            'saham_aktif_count' => $sahamAktifCount,
        ];
    }

    /**
     * Breakdown total dividen per tahun + growth% dibanding tahun
     * sebelumnya, untuk grafik bar (total) + line (growth) PRD Bab 7.3.
     * Hanya mengembalikan tahun yang benar-benar punya data (tidak
     * mengisi tahun kosong dengan nol secara paksa).
     *
     * @return array<int, array{year: int, total: string, growth_percentage: string|null}>
     */
    public function yearlyBreakdown(User $user): array
    {
        $rows = Dividend::where('user_id', $user->id)
            ->selectRaw('YEAR(tanggal) as year, SUM(total_diterima) as total')
            ->groupBy('year')
            ->orderBy('year')
            ->get();

        $result = [];
        $previousTotal = null;

        foreach ($rows as $row) {
            $total = bcadd((string) $row->total, '0', 2);

            $growth = $previousTotal === null
                ? null
                : $this->percentageGrowth($total, $previousTotal);

            $result[] = [
                'year' => (int) $row->year,
                'total' => $total,
                'growth_percentage' => $growth,
            ];

            $previousTotal = $total;
        }

        return $result;
    }

    private function percentageGrowth(string $current, string $previous): string
    {
        if (bccomp($previous, '0', self::CALC_SCALE) === 0) {
            return bccomp($current, '0', self::CALC_SCALE) > 0 ? '100.00' : '0.00';
        }

        $diff = bcsub($current, $previous, self::CALC_SCALE);

        return bcmul(bcdiv($diff, $previous, self::CALC_SCALE), '100', 2);
    }
}