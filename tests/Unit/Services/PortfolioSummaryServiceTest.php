<?php

namespace Tests\Unit\Services;

use App\Models\CashMutation;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\PortfolioSummaryService;
use App\Services\PortfolioValuationService;
use App\Services\ROECalculationService;
use App\Services\TransactionFifoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PortfolioSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    private PortfolioSummaryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PortfolioSummaryService(
            new CashSummaryService(),
            new PortfolioValuationService(),
        );
    }

    private function makeFifo(): TransactionFifoService
    {
        return new TransactionFifoService(new CashMutationService(new CashSummaryService()));
    }

    public function test_summary_returns_zero_when_no_data(): void
    {
        $user = User::factory()->create();

        $result = $this->service->summary($user);

        $this->assertSame('0.00', $result['total_equity']);
        $this->assertSame('0.00', $result['modal_bersih']);
        $this->assertSame('0.00', $result['unrealized_pnl']);
        $this->assertSame('0.00', $result['pnl_percentage']);
        $this->assertSame('0.00', $result['total_invested']);
        $this->assertSame('0.00', $result['saldo_kas']);
    }

    public function test_summary_calculates_all_six_numbers_correctly(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => now()->subDays(10),
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '9000000.00',
        ]);

        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => now()->subDays(9),
            'aksi' => 'BUY',
            'lot' => '2.0000',
            'harga' => '5000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->makeFifo()->recalculatePortfolio($stock->id);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '5500.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now(),
        ]);

        $result = $this->service->summary($user);

        $this->assertSame('1000000.00', $result['total_invested']);
        $this->assertSame('100000.00', $result['unrealized_pnl']);
        $this->assertSame('10100000.00', $result['total_equity']);
        $this->assertSame('10000000.00', $result['modal_bersih']);
        $this->assertSame('9000000.00', $result['saldo_kas']);
        $this->assertSame('10.00', $result['pnl_percentage']);
    }

    public function test_pnl_percentage_differs_from_roe_simple_due_to_idle_cash(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => now()->subDays(10),
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '9000000.00',
        ]);

        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => now()->subDays(9),
            'aksi' => 'BUY',
            'lot' => '2.0000',
            'harga' => '5000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->makeFifo()->recalculatePortfolio($stock->id);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '5500.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now(),
        ]);

        $summary = $this->service->summary($user);

        $roeService = new ROECalculationService(
            $this->makeFifo(),
            new CashSummaryService(),
            new PortfolioValuationService(),
        );
        $roe = $roeService->calculate($user, now()->subDays(10));

        $this->assertSame('10.00', $summary['pnl_percentage']);
        $this->assertSame('1.00', $roe['roe_simple']);
        $this->assertNotSame($summary['pnl_percentage'], $roe['roe_simple']);
    }

    public function test_summary_result_is_stored_in_cache(): void
    {
        $user = User::factory()->create();

        $this->assertFalse(Cache::has($this->service->cacheKey($user)));

        $this->service->summary($user);

        $this->assertTrue(Cache::has($this->service->cacheKey($user)));
    }

    public function test_forget_cache_forces_recalculation(): void
    {
        $user = User::factory()->create();

        $this->service->summary($user);

        CashMutation::factory()->for($user)->create([
            'tanggal' => now(),
            'tipe' => 'DEPOSIT',
            'jumlah' => '5000000.00',
            'saldo_kumulatif' => '5000000.00',
        ]);

        $this->service->forgetCache($user);

        $result = $this->service->summary($user);

        $this->assertSame('5000000.00', $result['modal_bersih']);
    }

    public function test_cache_key_is_scoped_per_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->assertNotSame(
            $this->service->cacheKey($userA),
            $this->service->cacheKey($userB)
        );
    }
}