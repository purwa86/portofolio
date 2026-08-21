<?php

namespace App\Services;

/**
 * GoalsProjectionService — proyeksi 5 tahun & estimasi waktu tercapai
 * (PRD Bab 7.5). ASUMSI REKAYASA karena PRD tidak menuliskan rumus
 * persis:
 * - Current value = Total Equity (PortfolioSummaryService), growth rate
 *   = Annualized ROE yang SUDAH disanitasi (ROECalculationService,
 *   dengan clamp cagr_min/max_percentage — PRD Bab 5.3). Proyeksi TIDAK
 *   mengulang sanitasi sendiri, murni reuse hasil yang sudah bersih.
 * - Proyeksi 5 tahun = compounding tahunan sederhana:
 *   nilai_tahun_n = nilai_sekarang x (1 + growth%)^n
 * - Estimasi waktu tercapai memakai logaritma (operasi float, bukan
 *   BCMath — BCMath tidak mendukung log, sama seperti pengecualian
 *   yang sudah dipakai untuk CAGR di ROECalculationService).
 */
class GoalsProjectionService
{
    private const CALC_SCALE = 10;

    /**
     * Progress dalam persen, di-clamp maksimal 100% meski current
     * melebihi target. Dibulatkan dengan round-half-up (bukan truncate
     * bawaan bcmul) — dibuktikan dari data referensi user: 88.675.056 /
     * 200.000.000 x 100 = 44.337528%, harus tampil 44.34, bukan 44.33.
     */
    public function progressPercentage(string $currentValue, string $targetValue): string
    {
        if (bccomp($targetValue, '0', self::CALC_SCALE) <= 0) {
            return '0.00';
        }

        $rawPercentage = bcmul(bcdiv($currentValue, $targetValue, self::CALC_SCALE), '100', self::CALC_SCALE);
        $rounded = $this->roundHalfUp($rawPercentage, 2);

        return bccomp($rounded, '100', 2) > 0 ? '100.00' : $rounded;
    }

    public function sisaTarget(string $currentValue, string $targetValue): string
    {
        $sisa = bcsub($targetValue, $currentValue, 2);

        return bccomp($sisa, '0', 2) < 0 ? '0.00' : $sisa;
    }

    public function isAchieved(string $currentValue, string $targetValue): bool
    {
        return bccomp($currentValue, $targetValue, self::CALC_SCALE) >= 0;
    }

    public function projectFiveYears(string $currentValue, string $annualGrowthPercentage): array
    {
        $growthRatio = 1 + ((float) $annualGrowthPercentage / 100);
        $current = (float) $currentValue;

        $projection = [];

        for ($year = 0; $year <= 5; $year++) {
            $value = $current * ($growthRatio ** $year);
            $projection[$year] = number_format(max(0, $value), 2, '.', '');
        }

        return $projection;
    }

    public function estimateYearsToReach(
        string $currentValue,
        string $targetValue,
        string $annualGrowthPercentage
    ): ?float {
        if ($this->isAchieved($currentValue, $targetValue)) {
            return 0.0;
        }

        $growthRatio = 1 + ((float) $annualGrowthPercentage / 100);

        if ($growthRatio <= 1.0 || (float) $currentValue <= 0) {
            return null;
        }

        $years = log((float) $targetValue / (float) $currentValue) / log($growthRatio);

        return round($years, 1);
    }

    /**
     * BCMath tidak punya fungsi round bawaan — bcmul/bcdiv/dst. selalu
     * TRUNCATE (memotong), bukan membulatkan. Helper ini menambahkan
     * 0.5 pada digit target sebelum truncate, menghasilkan round-half-up
     * standar tanpa kehilangan presisi desimal string.
     */
    private function roundHalfUp(string $value, int $decimals): string
    {
        $isNegative = bccomp($value, '0', self::CALC_SCALE) < 0;
        $absValue = $isNegative ? bcmul($value, '-1', self::CALC_SCALE) : $value;

        $halfStep = bcdiv('5', bcmul('1' . str_repeat('0', $decimals + 1), '1'), self::CALC_SCALE);
        $adjusted = bcadd($absValue, $halfStep, self::CALC_SCALE);
        $truncated = bcadd($adjusted, '0', $decimals);

        return $isNegative ? bcmul($truncated, '-1', $decimals) : $truncated;
    }
}