<?php

namespace Tests\Unit\Services;

use App\Services\GoalsProjectionService;
use Tests\TestCase;

class GoalsProjectionServiceTest extends TestCase
{
    private GoalsProjectionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GoalsProjectionService();
    }

    public function test_progress_percentage_calculates_correctly(): void
    {
        $result = $this->service->progressPercentage('88675056', '200000000');

        $this->assertSame('44.34', $result);
    }

    /**
     * Progress tidak boleh melebihi 100% meski current > target.
     */
    public function test_progress_percentage_is_capped_at_100(): void
    {
        $result = $this->service->progressPercentage('250000000', '200000000');

        $this->assertSame('100.00', $result);
    }

    public function test_progress_percentage_returns_zero_when_target_is_zero(): void
    {
        $this->assertSame('0.00', $this->service->progressPercentage('1000000', '0'));
    }

    public function test_sisa_target_calculates_correctly(): void
    {
        $result = $this->service->sisaTarget('88675056', '200000000');

        $this->assertSame('111324944.00', $result);
    }

    /**
     * Sisa tidak boleh negatif meski current melebihi target.
     */
    public function test_sisa_target_does_not_go_negative(): void
    {
        $result = $this->service->sisaTarget('250000000', '200000000');

        $this->assertSame('0.00', $result);
    }

    public function test_is_achieved_true_when_current_meets_or_exceeds_target(): void
    {
        $this->assertTrue($this->service->isAchieved('200000000', '200000000'));
        $this->assertTrue($this->service->isAchieved('250000000', '200000000'));
        $this->assertFalse($this->service->isAchieved('150000000', '200000000'));
    }

    /**
     * Proyeksi dengan growth 10%/tahun dari 100.000.000:
     * tahun 0: 100.000.000
     * tahun 1: 110.000.000
     * tahun 2: 121.000.000
     */
    public function test_project_five_years_compounds_correctly(): void
    {
        $projection = $this->service->projectFiveYears('100000000', '10.00');

        $this->assertSame('100000000.00', $projection[0]);
        $this->assertSame('110000000.00', $projection[1]);
        $this->assertSame('121000000.00', $projection[2]);
    }

    public function test_project_five_years_returns_six_data_points(): void
    {
        $projection = $this->service->projectFiveYears('100000000', '5.00');

        $this->assertCount(6, $projection);
    }

    /**
     * Growth negatif tidak boleh membuat proyeksi jadi angka negatif
     * (dibatasi minimal 0).
     */
    public function test_project_five_years_does_not_go_negative_with_negative_growth(): void
    {
        $projection = $this->service->projectFiveYears('1000000', '-90.00');

        foreach ($projection as $value) {
            $this->assertGreaterThanOrEqual(0, (float) $value);
        }
    }

    /**
     * Target sudah tercapai -> 0 tahun.
     */
    public function test_estimate_years_returns_zero_when_already_achieved(): void
    {
        $years = $this->service->estimateYearsToReach('200000000', '200000000', '10.00');

        $this->assertSame(0.0, $years);
    }

    /**
     * Growth 0 atau negatif dan target belum tercapai -> null
     * (tidak akan pernah tercapai secara matematis).
     */
    public function test_estimate_years_returns_null_when_growth_is_zero_or_negative(): void
    {
        $this->assertNull($this->service->estimateYearsToReach('100000000', '200000000', '0.00'));
        $this->assertNull($this->service->estimateYearsToReach('100000000', '200000000', '-5.00'));
    }

    /**
     * Growth 10%/tahun dari 100jt ke 200jt: years = ln(2)/ln(1.1) ≈ 7.27
     */
    public function test_estimate_years_calculates_correctly(): void
    {
        $years = $this->service->estimateYearsToReach('100000000', '200000000', '10.00');

        $this->assertEqualsWithDelta(7.27, $years, 0.05);
    }
}