<?php

namespace Tests\Unit\Services;

use App\Models\BenchmarkDaily;
use App\Models\CashMutation;
use App\Models\User;
use App\Services\BenchmarkSnapshotService;
use App\Services\CashSummaryService;
use App\Services\PortfolioSummaryService;
use App\Services\PortfolioValuationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakePriceSource;
use Tests\TestCase;

class BenchmarkSnapshotServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeService(array $prices = []): BenchmarkSnapshotService
    {
        return new BenchmarkSnapshotService(
            new FakePriceSource($prices),
            new PortfolioSummaryService(new CashSummaryService(), new PortfolioValuationService())
        );
    }

    /**
     * Snapshot pertama (tidak ada baris sebelumnya) harus punya
     * return_pct null, bukan error atau angka fiktif.
     */
    public function test_first_snapshot_has_null_return_percentages(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00', 'saldo_kumulatif' => '10000000.00',
        ]);

        $service = $this->makeService(['IHSG' => '7200.50']);

        $result = $service->recordSnapshot($user, new \DateTime('2026-01-01'));

        $this->assertNull($result->return_portfolio_pct);
        $this->assertNull($result->return_ihsg_pct);
        $this->assertSame('7200.50', $result->ihsg_close);
        $this->assertSame('10000000.00', $result->nav_portfolio);
    }

    /**
     * Snapshot kedua harus menghitung return_pct dibanding snapshot
     * sebelumnya. NAV naik dari 10.000.000 ke 10.500.000 = +5.00%.
     * IHSG naik dari 7200 ke 7344 = +2.00%.
     */
    public function test_second_snapshot_calculates_return_against_previous(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00', 'saldo_kumulatif' => '10000000.00',
        ]);

        $service = $this->makeService(['IHSG' => '7200.00']);
        $service->recordSnapshot($user, new \DateTime('2026-01-01'));

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-02', 'tipe' => 'DEPOSIT',
            'jumlah' => '500000.00', 'saldo_kumulatif' => '10500000.00',
        ]);

        $service2 = $this->makeService(['IHSG' => '7344.00']);
        $result = $service2->recordSnapshot($user, new \DateTime('2026-01-02'));

        $this->assertSame('5.0000', $result->return_portfolio_pct);
        $this->assertSame('2.0000', $result->return_ihsg_pct);
    }

    /**
     * Jika price source tidak menyediakan harga IHSG (null), snapshot
     * TETAP tercatat memakai last known value dari snapshot sebelumnya
     * — tidak gagal total (PRD Bab 9.2 filosofi last known value).
     */
    public function test_falls_back_to_last_known_ihsg_value_when_source_unavailable(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00', 'saldo_kumulatif' => '10000000.00',
        ]);

        $service1 = $this->makeService(['IHSG' => '7200.00']);
        $service1->recordSnapshot($user, new \DateTime('2026-01-01'));

        // Price source kedua TIDAK punya data IHSG sama sekali.
        $service2 = $this->makeService([]);
        $result = $service2->recordSnapshot($user, new \DateTime('2026-01-02'));

        $this->assertSame('7200.00', $result->ihsg_close);
        $this->assertNull($result->return_ihsg_pct);
    }

    /**
     * Memanggil recordSnapshot() dua kali untuk tanggal yang sama harus
     * menimpa (idempotent), bukan membuat baris duplikat.
     */
    public function test_recording_same_date_twice_updates_instead_of_duplicating(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00', 'saldo_kumulatif' => '10000000.00',
        ]);

        $service = $this->makeService(['IHSG' => '7200.00']);
        $service->recordSnapshot($user, new \DateTime('2026-01-01'));
        $service->recordSnapshot($user, new \DateTime('2026-01-01'));

        $this->assertSame(1, BenchmarkDaily::count());
    }

        public function test_cumulative_series_returns_empty_when_no_data(): void
    {
        $service = $this->makeService();

        $this->assertSame([], $service->cumulativeSeries());
    }

    /**
     * 3 hari: NAV 10.000.000 -> 10.500.000 -> 11.000.000, IHSG 7200 -> 7344 -> 7128.
     * Kumulatif dihitung dari hari pertama:
     * hari 1: portfolio 0%, ihsg 0%
     * hari 2: portfolio (10.5-10)/10*100=5.00%, ihsg (7344-7200)/7200*100=2.00%
     * hari 3: portfolio (11-10)/10*100=10.00%, ihsg (7128-7200)/7200*100=-1.00%
     */
    public function test_cumulative_series_calculates_percentage_from_first_day(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00', 'saldo_kumulatif' => '10000000.00',
        ]);
        $this->makeService(['IHSG' => '7200.00'])->recordSnapshot($user, new \DateTime('2026-01-01'));

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-02', 'tipe' => 'DEPOSIT',
            'jumlah' => '500000.00', 'saldo_kumulatif' => '10500000.00',
        ]);
        $this->makeService(['IHSG' => '7344.00'])->recordSnapshot($user, new \DateTime('2026-01-02'));

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-03', 'tipe' => 'DEPOSIT',
            'jumlah' => '500000.00', 'saldo_kumulatif' => '11000000.00',
        ]);
        $service = $this->makeService(['IHSG' => '7128.00']);
        $service->recordSnapshot($user, new \DateTime('2026-01-03'));

        $series = $service->cumulativeSeries();

        $this->assertCount(3, $series);
        $this->assertSame('0.0000', $series[0]['portfolio_pct']);
        $this->assertSame('5.0000', $series[1]['portfolio_pct']);
        $this->assertSame('10.0000', $series[2]['portfolio_pct']);
        $this->assertSame('0.0000', $series[0]['ihsg_pct']);
        $this->assertSame('2.0000', $series[1]['ihsg_pct']);
        $this->assertSame('-1.0000', $series[2]['ihsg_pct']);
    }

    /**
     * Override manual IHSG (via CLI --ihsg=) harus melewati price source
     * sepenuhnya, dipakai untuk simulasi data historis.
     */
    public function test_record_snapshot_uses_ihsg_override_bypassing_price_source(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00', 'saldo_kumulatif' => '10000000.00',
        ]);

        // FakePriceSource sengaja kosong — tidak ada data IHSG sama sekali.
        $service = $this->makeService([]);

        $result = $service->recordSnapshot($user, new \DateTime('2026-01-01'), '7500.00');

        $this->assertSame('7500.00', $result->ihsg_close);
    }
}