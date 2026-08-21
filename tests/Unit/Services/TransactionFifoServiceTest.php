<?php

namespace Tests\Unit\Services;

use App\Exceptions\InsufficientLotException;
use App\Exceptions\InsufficientSaldoException;
use App\Models\CashMutation;
use App\Models\Stock;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\TransactionFifoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionFifoServiceTest extends TestCase
{
    use RefreshDatabase;

    private TransactionFifoService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TransactionFifoService(
            new CashMutationService(new CashSummaryService())
        );
    }

    public function test_single_buy_sets_avg_price_correctly(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $portfolio = $this->service->recalculatePortfolio($stock->id);

        $this->assertSame('10.0000', $portfolio->lot);
        $this->assertSame('1000.00', $portfolio->avg_price);
        $this->assertSame('1000000.00', $portfolio->total_invested);
    }

    public function test_weighted_average_price_on_multiple_buys_with_different_lots(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-05',
            'aksi' => 'BUY',
            'lot' => '5.0000',
            'harga' => '4000.00',
            'total_termasuk_fee' => '2000000.00',
        ]);

        $portfolio = $this->service->recalculatePortfolio($stock->id);

        $this->assertSame('15.0000', $portfolio->lot);
        $this->assertSame('2000.00', $portfolio->avg_price);
        $this->assertSame('3000000.00', $portfolio->total_invested);
    }

    public function test_weighted_average_leans_toward_larger_lot(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '1.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '100000.00',
        ]);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-02',
            'aksi' => 'BUY',
            'lot' => '9.0000',
            'harga' => '5000.00',
            'total_termasuk_fee' => '4500000.00',
        ]);

        $portfolio = $this->service->recalculatePortfolio($stock->id);

        $this->assertSame('4600.00', $portfolio->avg_price);
    }

    public function test_sell_does_not_change_avg_price_only_reduces_lot(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-05',
            'aksi' => 'BUY',
            'lot' => '5.0000',
            'harga' => '4000.00',
            'total_termasuk_fee' => '2000000.00',
        ]);

        Transaction::factory()->for($stock)->sell()->create([
            'tanggal' => '2026-01-10',
            'lot' => '5.0000',
            'harga' => '3000.00',
            'total_termasuk_fee' => '1500000.00',
        ]);

        $portfolio = $this->service->recalculatePortfolio($stock->id);
        $realizedGain = $this->service->calculateRealizedGain($stock->id);

        $this->assertSame('10.0000', $portfolio->lot);
        $this->assertSame('2000.00', $portfolio->avg_price);
        $this->assertSame('500000.00', $realizedGain);
    }

    public function test_selling_more_than_owned_lot_throws_exception(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        Transaction::factory()->for($stock)->sell()->create([
            'tanggal' => '2026-01-05',
            'lot' => '15.0000',
            'harga' => '1200.00',
            'total_termasuk_fee' => '1800000.00',
        ]);

        $this->expectException(InsufficientLotException::class);

        $this->service->recalculatePortfolio($stock->id);
    }

    public function test_deleting_old_transaction_recalculates_consistently(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $secondBuy = Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-05',
            'aksi' => 'BUY',
            'lot' => '5.0000',
            'harga' => '4000.00',
            'total_termasuk_fee' => '2000000.00',
        ]);

        $this->service->recalculatePortfolio($stock->id);

        $this->service->deleteTransaction($secondBuy);

        $portfolio = $stock->portfolio()->first();

        $this->assertSame('10.0000', $portfolio->lot);
        $this->assertSame('1000.00', $portfolio->avg_price);
    }

    public function test_decimal_lot_precision_is_preserved(): void
    {
        $stock = Stock::factory()->create(['kategori' => 'LOGAM_MULIA']);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '0.0500',
            'harga' => '500000.00',
            'total_termasuk_fee' => '25000.00',
        ]);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-02',
            'aksi' => 'BUY',
            'lot' => '0.0300',
            'harga' => '600000.00',
            'total_termasuk_fee' => '18000.00',
        ]);

        $portfolio = $this->service->recalculatePortfolio($stock->id);

        $this->assertSame('0.0800', $portfolio->lot);
        $this->assertSame('537500.00', $portfolio->avg_price);
        $this->assertSame('43000.00', $portfolio->total_invested);
    }

    public function test_transactions_are_replayed_by_date_not_insertion_order(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->sell()->create([
            'tanggal' => '2026-01-10',
            'lot' => '5.0000',
            'harga' => '1500.00',
            'total_termasuk_fee' => '750000.00',
        ]);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $portfolio = $this->service->recalculatePortfolio($stock->id);

        $this->assertSame('5.0000', $portfolio->lot);
    }

    public function test_avg_price_resets_to_zero_after_full_sell(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        Transaction::factory()->for($stock)->sell()->create([
            'tanggal' => '2026-01-05',
            'lot' => '10.0000',
            'harga' => '1200.00',
            'total_termasuk_fee' => '1200000.00',
        ]);

        $portfolio = $this->service->recalculatePortfolio($stock->id);

        $this->assertSame('0.0000', $portfolio->lot);
        $this->assertSame('0.00', $portfolio->avg_price);
    }

    public function test_update_transaction_recalculates_portfolio(): void
    {
        $stock = Stock::factory()->create();

        $transaction = Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->service->recalculatePortfolio($stock->id);

        $this->service->updateTransaction($transaction, [
            'lot' => '10.0000',
            'harga' => '2000.00',
            'total_termasuk_fee' => '2000000.00',
        ]);

        $portfolio = $stock->portfolio()->first();

        $this->assertSame('2000.00', $portfolio->avg_price);
    }

    public function test_has_sufficient_lot_allows_editing_existing_sell_with_same_lot(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $sellTransaction = Transaction::factory()->for($stock)->sell()->create([
            'tanggal' => '2026-01-05',
            'lot' => '10.0000',
            'harga' => '1200.00',
            'total_termasuk_fee' => '1200000.00',
        ]);

        $this->service->recalculatePortfolio($stock->id);

        $this->assertTrue(
            $this->service->hasSufficientLot($stock->id, '10.0000', $sellTransaction->id)
        );
    }

    public function test_record_transaction_saves_user_id_despite_guarded_fillable(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2025-12-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '2000000.00',
            'saldo_kumulatif' => '2000000.00',
        ]);

        $transaction = $this->service->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->assertSame($user->id, $transaction->user_id);
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_realized_gain_for_transaction_returns_null_for_buy(): void
    {
        $stock = Stock::factory()->create();

        $buyTransaction = Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $result = $this->service->realizedGainForTransaction($buyTransaction);

        $this->assertNull($result);
    }

    public function test_realized_gain_for_transaction_returns_correct_snapshot_for_sell(): void
    {
        $stock = Stock::factory()->create();

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-05',
            'aksi' => 'BUY',
            'lot' => '5.0000',
            'harga' => '4000.00',
            'total_termasuk_fee' => '2000000.00',
        ]);

        $sellTransaction = Transaction::factory()->for($stock)->sell()->create([
            'tanggal' => '2026-01-10',
            'lot' => '5.0000',
            'harga' => '3000.00',
            'total_termasuk_fee' => '1500000.00',
        ]);

        $result = $this->service->realizedGainForTransaction($sellTransaction);

        $this->assertSame('2000.00', $result['avg_price_before']);
        $this->assertSame('500000.00', $result['realized_gain']);
    }

    /**
     * TEMUAN USER: BUY sebelumnya tidak pernah mengurangi kas. Sekarang
     * harus otomatis membuat CashMutation WITHDRAW.
     */
    public function test_buy_transaction_creates_linked_withdraw_cash_mutation(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2025-12-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '10000000.00',
        ]);

        $transaction = $this->service->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $linked = CashMutation::where('source_type', Transaction::class)
            ->where('source_id', $transaction->id)
            ->first();

        $this->assertNotNull($linked);
        $this->assertSame('WITHDRAW', $linked->tipe->value);
        $this->assertSame('1000000.00', $linked->jumlah);
        $this->assertSame('9000000.00', $linked->saldo_kumulatif);
    }

    /**
     * SELL harus DEPOSIT ke kas sejumlah NET setelah fee (fee dikurangkan,
     * bukan ditambahkan seperti bug sebelumnya).
     */
    public function test_sell_transaction_creates_linked_deposit_cash_mutation_net_of_fee(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2025-12-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '10000000.00',
        ]);

        $this->service->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $sellTransaction = $this->service->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-05',
            'aksi' => 'SELL',
            'lot' => '5.0000',
            'harga' => '1200.00',
            'fee' => '5000.00',
            'total_termasuk_fee' => '595000.00',
        ]);

        $linked = CashMutation::where('source_type', Transaction::class)
            ->where('source_id', $sellTransaction->id)
            ->first();

        $this->assertSame('DEPOSIT', $linked->tipe->value);
        $this->assertSame('595000.00', $linked->jumlah);
        $this->assertSame('9595000.00', $linked->saldo_kumulatif);
    }

    /**
     * BUY yang melebihi saldo kas harus ditolak, dan seluruh perubahan
     * (Transaction + Portfolio + CashMutation) harus di-rollback total.
     */
    public function test_buy_exceeding_cash_balance_throws_and_rolls_back_transaction_too(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2025-12-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '100000.00',
            'saldo_kumulatif' => '100000.00',
        ]);

        $this->expectException(InsufficientSaldoException::class);

        $this->service->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);
    }

    public function test_failed_buy_does_not_persist_transaction_or_cash_mutation(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2025-12-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '100000.00',
            'saldo_kumulatif' => '100000.00',
        ]);

        try {
            $this->service->recordTransaction([
                'user_id' => $user->id,
                'stock_id' => $stock->id,
                'tanggal' => '2026-01-01',
                'aksi' => 'BUY',
                'lot' => '10.0000',
                'harga' => '1000.00',
                'fee' => '0.00',
                'total_termasuk_fee' => '1000000.00',
            ]);
        } catch (InsufficientSaldoException) {
            // diharapkan
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('cash_mutations', 1);
    }

    public function test_deleting_transaction_removes_linked_cash_mutation(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2025-12-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '10000000.00',
        ]);

        $transaction = $this->service->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->service->deleteTransaction($transaction->fresh());

        $this->assertDatabaseMissing('cash_mutations', [
            'source_type' => Transaction::class,
            'source_id' => $transaction->id,
        ]);

        $latestMutation = CashMutation::where('user_id', $user->id)
            ->orderByDesc('tanggal')->orderByDesc('id')->first();

        $this->assertSame('10000000.00', $latestMutation->saldo_kumulatif);
    }

    public function test_updating_transaction_updates_linked_cash_mutation_amount(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2025-12-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00',
            'saldo_kumulatif' => '10000000.00',
        ]);

        $transaction = $this->service->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->service->updateTransaction($transaction, [
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1500.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '1500000.00',
        ]);

        $linkedCount = CashMutation::where('source_type', Transaction::class)
            ->where('source_id', $transaction->id)
            ->count();

        $this->assertSame(1, $linkedCount);

        $linked = CashMutation::where('source_type', Transaction::class)
            ->where('source_id', $transaction->id)
            ->first();

        $this->assertSame('1500000.00', $linked->jumlah);
        $this->assertSame('8500000.00', $linked->saldo_kumulatif);
    }

    /**
     * Kompatibilitas mundur: transaksi yang dibuat lewat Eloquent langsung
     * (bukan lewat recordTransaction()) tidak punya link kas. Update
     * terhadapnya harus tetap aman, tidak crash, tidak diam-diam membuat
     * link baru yang bisa memicu efek samping tak terduga.
     */
    public function test_transaction_created_without_service_has_no_linked_mutation_and_update_does_not_crash(): void
    {
        $stock = Stock::factory()->create();

        $transaction = Transaction::factory()->for($stock)->create([
            'tanggal' => '2026-01-01',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '1000.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $this->service->updateTransaction($transaction, [
            'lot' => '10.0000',
            'harga' => '1200.00',
            'total_termasuk_fee' => '1200000.00',
        ]);

        $this->assertDatabaseCount('cash_mutations', 0);
    }
}