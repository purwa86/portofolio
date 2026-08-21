<?php

namespace Tests\Unit\Services;

use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\Transaction;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\PortfolioValuationService;
use App\Services\TransactionFifoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioValuationServiceTest extends TestCase
{
    use RefreshDatabase;

    private PortfolioValuationService $service;
    private TransactionFifoService $fifo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PortfolioValuationService();
        $this->fifo = new TransactionFifoService(new CashMutationService(new CashSummaryService()));
    }

    public function test_holdings_returns_empty_when_no_positions(): void
    {
        $this->assertSame([], $this->service->holdings());
    }

    public function test_holdings_computes_pnl_correctly_for_single_stock(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '2.0000',
            'harga' => '5000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);
        $this->fifo->recalculatePortfolio($stock->id);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '6000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now(),
        ]);

        $holdings = $this->service->holdings();

        $this->assertCount(1, $holdings);
        $this->assertSame('1000000.00', $holdings[0]['invested']);
        $this->assertSame('1200000.00', $holdings[0]['market_value']);
        $this->assertSame('200000.00', $holdings[0]['pnl']);
        $this->assertSame('20.00', $holdings[0]['pnl_percentage']);
    }

    public function test_holdings_excludes_fully_sold_positions(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '5.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '500000.00',
        ]);

        Transaction::factory()->for($stock)->sell()->create([
            'tanggal' => '2026-01-05',
            'lot' => '5.0000',
            'harga' => '1200.00',
            'total_termasuk_fee' => '600000.00',
        ]);

        $this->fifo->recalculatePortfolio($stock->id);

        $this->assertSame([], $this->service->holdings());
    }

    public function test_holdings_supports_three_sort_modes(): void
    {
        $antm = Stock::factory()->create(['ticker' => 'ANTM']);
        Transaction::factory()->for($antm)->create([
            'tanggal' => '2026-01-01', 'aksi' => 'BUY',
            'lot' => '1.0000', 'harga' => '100.00', 'total_termasuk_fee' => '10000.00',
        ]);
        $this->fifo->recalculatePortfolio($antm->id);
        StockPrice::create([
            'stock_id' => $antm->id, 'harga' => '200.00',
            'is_locked_manual' => false, 'diperbarui_pada' => now(),
        ]);

        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        Transaction::factory()->for($bbca)->create([
            'tanggal' => '2026-01-01', 'aksi' => 'BUY',
            'lot' => '2.0000', 'harga' => '5000.00', 'total_termasuk_fee' => '1000000.00',
        ]);
        $this->fifo->recalculatePortfolio($bbca->id);
        StockPrice::create([
            'stock_id' => $bbca->id, 'harga' => '6000.00',
            'is_locked_manual' => false, 'diperbarui_pada' => now(),
        ]);

        $tlkm = Stock::factory()->create(['ticker' => 'TLKM']);
        Transaction::factory()->for($tlkm)->create([
            'tanggal' => '2026-01-01', 'aksi' => 'BUY',
            'lot' => '1.0000', 'harga' => '1000.00', 'total_termasuk_fee' => '100000.00',
        ]);
        $this->fifo->recalculatePortfolio($tlkm->id);
        StockPrice::create([
            'stock_id' => $tlkm->id, 'harga' => '900.00',
            'is_locked_manual' => false, 'diperbarui_pada' => now(),
        ]);

        $byPnl = $this->service->holdings('pnl_percentage');
        $this->assertSame(['ANTM', 'BBCA', 'TLKM'], array_column(array_column($byPnl, 'stock'), 'ticker'));

        $byInvested = $this->service->holdings('invested');
        $this->assertSame(['BBCA', 'TLKM', 'ANTM'], array_column(array_column($byInvested, 'stock'), 'ticker'));

        $byTicker = $this->service->holdings('ticker');
        $this->assertSame(['ANTM', 'BBCA', 'TLKM'], array_column(array_column($byTicker, 'stock'), 'ticker'));
    }
}