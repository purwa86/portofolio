<?php

namespace Tests\Unit\Services;

use App\Models\Stock;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\DividendService;
use App\Services\TransactionFifoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    private CashSummaryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CashSummaryService();
    }

    public function test_modal_disetor_returns_zero_when_no_manual_mutation(): void
    {
        $user = User::factory()->create();

        $this->assertSame('0.00', $this->service->modalDisetor($user));
    }

    public function test_modal_disetor_reflects_manual_deposit_and_withdraw_only(): void
    {
        $user = User::factory()->create();
        $cashService = new CashMutationService($this->service);

        $cashService->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '50000000.00',
        ]);

        $cashService->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-10',
            'tipe' => 'WITHDRAW',
            'jumlah' => '5000000.00',
        ]);

        $this->assertSame('45000000.00', $this->service->modalDisetor($user));
    }

    /**
     * TEMUAN USER: setelah BUY otomatis mencatat WITHDRAW ke
     * cash_mutations, Modal Disetor HARUS TETAP UTUH — hanya Saldo Kas
     * yang berkurang. Test regresi kunci untuk bug ini.
     */
    public function test_modal_disetor_is_not_reduced_by_buy_transaction(): void
    {
        $user = User::factory()->create();
        $cashService = new CashMutationService($this->service);
        $fifoService = new TransactionFifoService($cashService);
        $stock = Stock::factory()->create();

        $cashService->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '50000000.00',
        ]);

        $fifoService->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-05',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '6000.00',
            'fee' => '5000.00',
            'total_termasuk_fee' => '6005000.00',
        ]);

        $this->assertSame('50000000.00', $this->service->modalDisetor($user));
        $this->assertSame('43995000.00', $this->service->saldoKasTerkini($user));
    }

    /**
     * TEMUAN USER: dividen yang masuk otomatis sebagai DEPOSIT ke kas
     * TIDAK BOLEH ikut menambah Modal Disetor — itu return investasi,
     * bukan setoran modal baru.
     */
    public function test_modal_disetor_is_not_increased_by_dividend(): void
    {
        $user = User::factory()->create();
        $cashService = new CashMutationService($this->service);
        $dividendService = new DividendService($cashService);
        $stock = Stock::factory()->create(['kategori' => 'SAHAM']);

        $cashService->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '50000000.00',
        ]);

        $dividendService->recordDividend([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-10',
            'dps' => '300.00',
            'lot' => '1.0000',
        ]);

        $this->assertSame('50000000.00', $this->service->modalDisetor($user));
        $this->assertSame('50030000.00', $this->service->saldoKasTerkini($user));
    }

    /**
     * Jika seluruh saldo kas terpakai membeli saham, Modal Disetor tetap
     * utuh (BUKAN ikut jadi 0 seperti Saldo Kas) — jawaban langsung
     * pertanyaan user "kalau kas habis apakah modal juga jadi 0".
     */
    public function test_modal_disetor_remains_intact_even_when_cash_fully_depleted(): void
    {
        $user = User::factory()->create();
        $cashService = new CashMutationService($this->service);
        $fifoService = new TransactionFifoService($cashService);
        $stock = Stock::factory()->create();

        $cashService->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '6000000.00',
        ]);

        $fifoService->recordTransaction([
            'user_id' => $user->id,
            'stock_id' => $stock->id,
            'tanggal' => '2026-01-05',
            'aksi' => 'BUY',
            'lot' => '10.0000',
            'harga' => '6000.00',
            'fee' => '0.00',
            'total_termasuk_fee' => '6000000.00',
        ]);

        $this->assertSame('6000000.00', $this->service->modalDisetor($user));
        $this->assertSame('0.00', $this->service->saldoKasTerkini($user));
    }

    public function test_deposit_withdraw_breakdown_counts_manual_mutations_only(): void
    {
        $user = User::factory()->create();
        $cashService = new CashMutationService($this->service);

        $cashService->recordMutation([
            'user_id' => $user->id, 'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT', 'jumlah' => '10000000.00',
        ]);

        $cashService->recordMutation([
            'user_id' => $user->id, 'tanggal' => '2026-01-05',
            'tipe' => 'DEPOSIT', 'jumlah' => '5000000.00',
        ]);

        $cashService->recordMutation([
            'user_id' => $user->id, 'tanggal' => '2026-01-10',
            'tipe' => 'WITHDRAW', 'jumlah' => '2000000.00',
        ]);

        $fifoService = new TransactionFifoService($cashService);
        $stock = Stock::factory()->create();

        $fifoService->recordTransaction([
            'user_id' => $user->id, 'stock_id' => $stock->id,
            'tanggal' => '2026-01-15', 'aksi' => 'BUY',
            'lot' => '10.0000', 'harga' => '1000.00', 'fee' => '0.00',
            'total_termasuk_fee' => '1000000.00',
        ]);

        $result = $this->service->depositWithdrawBreakdown($user);

        $this->assertSame(2, $result['deposit_count']);
        $this->assertSame('15000000.00', $result['deposit_total']);
        $this->assertSame(1, $result['withdraw_count']);
        $this->assertSame('2000000.00', $result['withdraw_total']);
    }
}