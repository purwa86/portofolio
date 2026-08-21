<?php

namespace Tests\Unit\Services;

use App\Models\CashMutation;
use App\Models\Stock;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\TradeStatsService;
use App\Services\TransactionFifoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradeStatsServiceTest extends TestCase
{
    use RefreshDatabase;

    private TradeStatsService $service;
    private TransactionFifoService $fifo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fifo = new TransactionFifoService(new CashMutationService(new CashSummaryService()));
        $this->service = new TradeStatsService($this->fifo);
    }

    public function test_stats_returns_zero_when_no_sell_transactions(): void
    {
        $user = User::factory()->create();

        $result = $this->service->stats($user);

        $this->assertSame('0.00', $result['win_rate']);
        $this->assertNull($result['profit_factor']);
        $this->assertSame(0, $result['total_order']);
    }

    /**
     * BUY 10 lot @1000 (invested 1.000.000). Jual 3 lot @1500 (win,
     * gain=(1500-1000)*3*100=150.000). Jual 3 lot @800 (loss,
     * gain=(800-1000)*3*100=-60.000).
     * win_rate = 1/2*100 = 50.00%
     * profit_factor = 150.000/60.000 = 2.50
     * total_transaksi (SELL saja) = 450.000+240.000 = 690.000
     */
    public function test_stats_calculates_win_rate_and_profit_factor_correctly(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '5000000.00', 'saldo_kumulatif' => '5000000.00',
        ]);

        $this->fifo->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-01', 'aksi' => 'BUY',
            'lot' => '10.0000', 'harga' => '1000.00', 'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->fifo->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-05', 'aksi' => 'SELL',
            'lot' => '3.0000', 'harga' => '1500.00', 'fee' => '0.00',
            'total_termasuk_fee' => '450000.00',
        ]);

        $this->fifo->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-06', 'aksi' => 'SELL',
            'lot' => '3.0000', 'harga' => '800.00', 'fee' => '0.00',
            'total_termasuk_fee' => '240000.00',
        ]);

        $result = $this->service->stats($user);

        $this->assertSame(2, $result['total_order']);
        $this->assertSame(1, $result['wins']);
        $this->assertSame(1, $result['losses']);
        $this->assertSame('50.00', $result['win_rate']);
        $this->assertSame('2.50', $result['profit_factor']);
        $this->assertSame('690000.00', $result['total_transaksi']);
        $this->assertSame('150000.00', $result['max_profit']);
        $this->assertSame('-60000.00', $result['max_loss']);
    }

    /**
     * Tidak ada trade rugi sama sekali -> profit_factor harus null
     * (bukan angka fiktif atau division-by-zero crash).
     */
    public function test_profit_factor_is_null_when_no_losing_trades(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '5000000.00', 'saldo_kumulatif' => '5000000.00',
        ]);

        $this->fifo->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-01', 'aksi' => 'BUY',
            'lot' => '10.0000', 'harga' => '1000.00', 'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->fifo->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-05', 'aksi' => 'SELL',
            'lot' => '5.0000', 'harga' => '1500.00', 'fee' => '0.00',
            'total_termasuk_fee' => '750000.00',
        ]);

        $result = $this->service->stats($user);

        $this->assertNull($result['profit_factor']);
        $this->assertSame('100.00', $result['win_rate']);
    }

    /**
     * Trade breakeven (gain=0) dihitung di total_order tapi TIDAK
     * masuk wins maupun losses.
     */
    public function test_breakeven_trade_is_excluded_from_wins_and_losses(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '5000000.00', 'saldo_kumulatif' => '5000000.00',
        ]);

        $this->fifo->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-01', 'aksi' => 'BUY',
            'lot' => '10.0000', 'harga' => '1000.00', 'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->fifo->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-05', 'aksi' => 'SELL',
            'lot' => '5.0000', 'harga' => '1000.00', 'fee' => '0.00',
            'total_termasuk_fee' => '500000.00',
        ]);

        $result = $this->service->stats($user);

        $this->assertSame(1, $result['total_order']);
        $this->assertSame(0, $result['wins']);
        $this->assertSame(0, $result['losses']);
        $this->assertSame('0.00', $result['win_rate']);
    }
}