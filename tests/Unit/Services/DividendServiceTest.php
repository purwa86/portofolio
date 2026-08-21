<?php

namespace Tests\Unit\Services;

use App\Models\CashMutation;
use App\Models\Dividend;
use App\Models\Stock;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\DividendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DividendServiceTest extends TestCase
{
    use RefreshDatabase;

    private DividendService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new DividendService(
            new CashMutationService(new CashSummaryService())
        );
    }

    public function test_record_dividend_applies_lembar_multiplier_for_saham(): void
    {
        $stock = Stock::factory()->create(['kategori' => 'SAHAM']);
        $user = User::factory()->create();

        $dividend = $this->service->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-08-10',
            'dps' => '2.50',
            'lot' => '17.0000',
        ]);

        $this->assertSame('4250.00', $dividend->total_diterima);
    }

    public function test_record_dividend_does_not_apply_multiplier_for_logam_mulia(): void
    {
        $stock = Stock::factory()->create(['kategori' => 'LOGAM_MULIA']);
        $user = User::factory()->create();

        $dividend = $this->service->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-08-10',
            'dps' => '1000.00',
            'lot' => '0.0500',
        ]);

        $this->assertSame('50.00', $dividend->total_diterima);
    }

    public function test_update_dividend_recalculates_total_diterima(): void
    {
        $stock = Stock::factory()->create(['kategori' => 'SAHAM']);
        $user = User::factory()->create();

        $dividend = $this->service->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-08-10',
            'dps' => '2.50',
            'lot' => '17.0000',
        ]);

        $this->service->updateDividend($dividend, [
            'dps' => '3.00',
            'lot' => '17.0000',
        ]);

        $this->assertSame('5100.00', $dividend->fresh()->total_diterima);
    }

    public function test_record_dividend_saves_user_id_despite_guarded_fillable(): void
    {
        $stock = Stock::factory()->create();
        $user = User::factory()->create();

        $dividend = $this->service->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-08-10',
            'dps' => '10.00',
            'lot' => '1.0000',
        ]);

        $this->assertSame($user->id, $dividend->user_id);
        $this->assertDatabaseHas('dividends', [
            'id' => $dividend->id,
            'user_id' => $user->id,
        ]);
    }

    /**
     * TEMUAN USER: dividen sebelumnya "menguap", tidak pernah masuk
     * saldo kas. Sekarang harus otomatis membuat CashMutation DEPOSIT.
     */
    public function test_record_dividend_creates_linked_deposit_cash_mutation(): void
    {
        $stock = Stock::factory()->create(['kategori' => 'SAHAM']);
        $user = User::factory()->create();

        $dividend = $this->service->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-08-10',
            'dps' => '2.50',
            'lot' => '17.0000',
        ]);

        $linked = CashMutation::where('source_type', Dividend::class)
            ->where('source_id', $dividend->id)
            ->first();

        $this->assertNotNull($linked);
        $this->assertSame('DEPOSIT', $linked->tipe->value);
        $this->assertSame('4250.00', $linked->jumlah);
        $this->assertSame('4250.00', $linked->saldo_kumulatif);
    }

    public function test_deleting_dividend_removes_linked_cash_mutation(): void
    {
        $stock = Stock::factory()->create(['kategori' => 'SAHAM']);
        $user = User::factory()->create();

        $dividend = $this->service->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-08-10',
            'dps' => '2.50',
            'lot' => '17.0000',
        ]);

        $this->service->deleteDividend($dividend->fresh());

        $this->assertDatabaseMissing('cash_mutations', [
            'source_type' => Dividend::class,
            'source_id' => $dividend->id,
        ]);
    }

    public function test_updating_dividend_updates_linked_cash_mutation_amount(): void
    {
        $stock = Stock::factory()->create(['kategori' => 'SAHAM']);
        $user = User::factory()->create();

        $dividend = $this->service->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-08-10',
            'dps' => '2.50',
            'lot' => '17.0000',
        ]);

        $this->service->updateDividend($dividend, [
            'dps' => '3.00',
            'lot' => '17.0000',
        ]);

        $linkedCount = CashMutation::where('source_type', Dividend::class)
            ->where('source_id', $dividend->id)
            ->count();

        $this->assertSame(1, $linkedCount);

        $linked = CashMutation::where('source_type', Dividend::class)
            ->where('source_id', $dividend->id)
            ->first();

        $this->assertSame('5100.00', $linked->jumlah);
    }
}