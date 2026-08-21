<?php

namespace Tests\Unit\Services;

use App\Models\CashMutation;
use App\Models\Dividend;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\PortfolioValuationService;
use App\Services\ROECalculationService;
use App\Services\TransactionFifoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ROECalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ROECalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ROECalculationService(
            $this->makeFifo(),
            new CashSummaryService(),
            new PortfolioValuationService(),
        );
    }

    private function makeFifo(): TransactionFifoService
    {
        return new TransactionFifoService(new CashMutationService(new CashSummaryService()));
    }

    public function test_roe_returns_zero_when_no_modal_disetor(): void
    {
        $user = User::factory()->create();

        $result = $this->service->calculate($user, now()->subDays(30));

        $this->assertSame('0.00', $result['roe_simple']);
        $this->assertSame('0.00', $result['roe_total_return']);
        $this->assertSame('0.00', $result['roe_annualized']);
    }

    public function test_simple_roe_excludes_realized_and_dividend_while_total_return_includes_them(): void
    {
        $user = User::factory()->create();
        $fifo = $this->makeFifo();

        CashMutation::factory()->for($user)->create([
            'tanggal' => now()->subDays(30),
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '10000000.00',
        ]);

        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => now()->subDays(29),
            'aksi' => 'BUY',
            'lot' => '2.0000',
            'harga' => '5000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        Transaction::factory()->for($stock)->sell()->create([
            'user_id' => $user->id,
            'tanggal' => now()->subDays(20),
            'lot' => '1.0000',
            'harga' => '7000.00',
            'total_termasuk_fee' => '700000.00',
        ]);

        $fifo->recalculatePortfolio($stock->id);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '6000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now(),
        ]);

        Dividend::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => now()->subDays(15),
            'dps' => '50000.00',
            'lot' => '1.0000',
            'total_diterima' => '50000.00',
        ]);

        $result = $this->service->calculate($user, now()->subDays(30));

        $this->assertSame('200000.00', $result['realized_pnl']);
        $this->assertSame('100000.00', $result['unrealized_pnl']);
        $this->assertSame('1.00', $result['roe_simple']);
        $this->assertSame('3.50', $result['roe_total_return']);
    }

    public function test_annualized_roe_with_exactly_365_days(): void
    {
        $user = User::factory()->create();
        $tanggalMulai = now()->subDays(365);

        CashMutation::factory()->for($user)->create([
            'tanggal' => $tanggalMulai,
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '9000000.00',
        ]);

        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => $tanggalMulai->copy()->addDay(),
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

        $result = $this->service->calculate($user, $tanggalMulai);

        $this->assertSame('1.00', $result['roe_annualized']);
    }

    public function test_annualized_roe_falls_back_to_total_return_when_period_too_short(): void
    {
        $user = User::factory()->create();
        $tanggalMulai = now()->subDays(3);

        CashMutation::factory()->for($user)->create([
            'tanggal' => $tanggalMulai,
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '10000000.00',
        ]);

        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'user_id' => $user->id,
            'tanggal' => $tanggalMulai,
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '100000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->makeFifo()->recalculatePortfolio($stock->id);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '120000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now(),
        ]);

        $result = $this->service->calculate($user, $tanggalMulai);

        $this->assertSame($result['roe_total_return'], $result['roe_annualized']);
    }

    public function test_annualized_roe_is_clamped_to_configured_bounds(): void
    {
        $userGain = User::factory()->create();
        $tanggalGain = now()->subDays(10);

        CashMutation::factory()->for($userGain)->create([
            'tanggal' => $tanggalGain,
            'tipe' => 'DEPOSIT',
            'jumlah' => '1000000.00',
            'saldo_kumulatif' => '1300000.00',
        ]);

        $resultGain = $this->service->calculate($userGain, $tanggalGain);
        $this->assertSame('100.00', $resultGain['roe_annualized']);

        $userLoss = User::factory()->create();
        $tanggalLoss = now()->subDays(30);

        CashMutation::factory()->for($userLoss)->create([
            'tanggal' => $tanggalLoss,
            'tipe' => 'DEPOSIT',
            'jumlah' => '1000000.00',
            'saldo_kumulatif' => '0.00',
        ]);

        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'user_id' => $userLoss->id,
            'tanggal' => $tanggalLoss,
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '100000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->makeFifo()->recalculatePortfolio($stock->id);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '0.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now(),
        ]);

        $resultLoss = $this->service->calculate($userLoss, $tanggalLoss);
        $this->assertSame('0.00', $resultLoss['total_equity']);
        $this->assertSame('-90.00', $resultLoss['roe_annualized']);
    }
}