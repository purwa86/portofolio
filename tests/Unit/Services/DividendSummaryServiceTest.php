<?php

namespace Tests\Unit\Services;

use App\Models\Dividend;
use App\Models\Stock;
use App\Models\User;
use App\Services\DividendSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DividendSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    private DividendSummaryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-08-15'));

        $this->service = new DividendSummaryService();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_summary_returns_zero_when_no_dividends(): void
    {
        $user = User::factory()->create();

        $result = $this->service->summary($user);

        $this->assertSame('0.00', $result['total_all_time']);
        $this->assertSame('0.00', $result['total_tahun_ini']);
        $this->assertSame('0.00', $result['growth_percentage']);
        $this->assertSame('0.00', $result['rata_rata_per_bulan']);
        $this->assertSame(0, $result['saham_aktif_count']);
    }

    public function test_total_all_time_sums_dividends_across_all_years(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => '2024-01-01',
            'total_diterima' => '100000.00',
        ]);

        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => '2026-08-01',
            'total_diterima' => '200000.00',
        ]);

        $result = $this->service->summary($user);

        $this->assertSame('300000.00', $result['total_all_time']);
    }

    /**
     * Tahun lalu 1.000.000, tahun ini 1.250.000 -> growth = 25.00%.
     * Bulan berjalan (Agustus=8) -> rata_rata = 1.250.000/8 = 156.250,00.
     */
    public function test_growth_percentage_and_monthly_average_calculate_correctly(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => '2025-06-01',
            'total_diterima' => '1000000.00',
        ]);

        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => '2026-08-01',
            'total_diterima' => '1250000.00',
        ]);

        $result = $this->service->summary($user);

        $this->assertSame('1250000.00', $result['total_tahun_ini']);
        $this->assertSame('25.00', $result['growth_percentage']);
        $this->assertSame('156250.00', $result['rata_rata_per_bulan']);
    }

    /**
     * Tahun lalu tidak ada data sama sekali, tahun ini ada -> growth
     * dianggap 100.00% (bukan infinity/error).
     */
    public function test_growth_percentage_is_100_when_no_previous_year_data(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => '2026-08-01',
            'total_diterima' => '500000.00',
        ]);

        $result = $this->service->summary($user);

        $this->assertSame('100.00', $result['growth_percentage']);
    }

    /**
     * Stock yang sama menerima dividen 2x hanya dihitung 1 kali
     * (distinct), stock berbeda dihitung terpisah.
     */
    public function test_saham_aktif_count_counts_distinct_stocks_only(): void
    {
        $user = User::factory()->create();
        $stockA = Stock::factory()->create();
        $stockB = Stock::factory()->create();

        Dividend::factory()->for($stockA)->create(['user_id' => $user->id, 'tanggal' => '2026-01-01']);
        Dividend::factory()->for($stockA)->create(['user_id' => $user->id, 'tanggal' => '2026-06-01']);
        Dividend::factory()->for($stockB)->create(['user_id' => $user->id, 'tanggal' => '2026-03-01']);

        $result = $this->service->summary($user);

        $this->assertSame(2, $result['saham_aktif_count']);
    }

        public function test_yearly_breakdown_returns_empty_when_no_dividends(): void
    {
        $user = User::factory()->create();

        $this->assertSame([], $this->service->yearlyBreakdown($user));
    }

    /**
     * 3 tahun data: 2024=1.000.000, 2025=1.500.000, 2026=1.200.000.
     * Tahun pertama growth_percentage = null (tidak ada pembanding).
     * 2025 growth = (1.500.000-1.000.000)/1.000.000*100 = 50.00%
     * 2026 growth = (1.200.000-1.500.000)/1.500.000*100 = -20.00%
     */
    public function test_yearly_breakdown_calculates_growth_against_previous_year_in_sequence(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id, 'tanggal' => '2024-06-01', 'total_diterima' => '1000000.00',
        ]);
        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id, 'tanggal' => '2025-06-01', 'total_diterima' => '1500000.00',
        ]);
        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id, 'tanggal' => '2026-06-01', 'total_diterima' => '1200000.00',
        ]);

        $result = $this->service->yearlyBreakdown($user);

        $this->assertCount(3, $result);
        $this->assertSame(2024, $result[0]['year']);
        $this->assertNull($result[0]['growth_percentage']);
        $this->assertSame('1000000.00', $result[0]['total']);

        $this->assertSame(2025, $result[1]['year']);
        $this->assertSame('50.00', $result[1]['growth_percentage']);

        $this->assertSame(2026, $result[2]['year']);
        $this->assertSame('-20.00', $result[2]['growth_percentage']);
    }

    /**
     * Multiple dividen di tahun yang sama harus dijumlahkan jadi satu
     * baris per tahun, bukan baris terpisah.
     */
    public function test_yearly_breakdown_sums_multiple_dividends_within_same_year(): void
    {
        $user = User::factory()->create();
        $stockA = Stock::factory()->create();
        $stockB = Stock::factory()->create();

        Dividend::factory()->for($stockA)->create([
            'user_id' => $user->id, 'tanggal' => '2026-03-01', 'total_diterima' => '500000.00',
        ]);
        Dividend::factory()->for($stockB)->create([
            'user_id' => $user->id, 'tanggal' => '2026-08-01', 'total_diterima' => '300000.00',
        ]);

        $result = $this->service->yearlyBreakdown($user);

        $this->assertCount(1, $result);
        $this->assertSame('800000.00', $result[0]['total']);
    }
}