<?php

namespace Tests\Unit\Services;

use App\Exceptions\InsufficientSaldoException;
use App\Models\CashMutation;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashMutationServiceTest extends TestCase
{
    use RefreshDatabase;

    private CashMutationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CashMutationService(new CashSummaryService());
    }

    /**
     * Deposit berturut-turut harus menghasilkan running balance yang
     * benar secara kronologis: 1.000.000 -> 1.500.000 -> 1.200.000.
     */
    public function test_sequential_deposits_and_withdraw_produce_correct_running_balance(): void
    {
        $user = User::factory()->create();

        $m1 = $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '1000000.00',
        ]);

        $m2 = $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-05',
            'tipe' => 'DEPOSIT',
            'jumlah' => '500000.00',
        ]);

        $m3 = $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-10',
            'tipe' => 'WITHDRAW',
            'jumlah' => '300000.00',
        ]);

        $this->assertSame('1000000.00', $m1->fresh()->saldo_kumulatif);
        $this->assertSame('1500000.00', $m2->fresh()->saldo_kumulatif);
        $this->assertSame('1200000.00', $m3->fresh()->saldo_kumulatif);
    }

    /**
     * WITHDRAW yang melebihi saldo yang ada harus melempar exception
     * dan TIDAK meninggalkan jejak di database sama sekali (rollback
     * penuh, DB::transaction).
     */
    public function test_withdraw_exceeding_balance_throws_and_rolls_back(): void
    {
        $user = User::factory()->create();

        $this->expectException(InsufficientSaldoException::class);

        $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'WITHDRAW',
            'jumlah' => '100000.00',
        ]);
    }

    public function test_failed_withdraw_does_not_persist_any_row(): void
    {
        $user = User::factory()->create();

        try {
            $this->service->recordMutation([
                'user_id' => $user->id,
                'tanggal' => '2026-01-01',
                'tipe' => 'WITHDRAW',
                'jumlah' => '100000.00',
            ]);
        } catch (InsufficientSaldoException) {
            // diharapkan
        }

        $this->assertDatabaseCount('cash_mutations', 0);
    }

    /**
     * Menghapus mutasi di tengah kronologi harus membuat saldo mutasi
     * setelahnya ter-recalculate ulang secara konsisten (PRD Bab 6.4
     * prinsip yang sama diterapkan untuk domain kas).
     *
     * Deposit 100rb, 50rb, 30rb -> saldo: 100rb, 150rb, 180rb.
     * Hapus mutasi kedua (50rb) -> sisa: 100rb, 130rb (bukan 100rb, 180rb).
     */
    public function test_deleting_middle_mutation_recalculates_subsequent_balances(): void
    {
        $user = User::factory()->create();

        $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '100000.00',
        ]);

        $middle = $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-05',
            'tipe' => 'DEPOSIT',
            'jumlah' => '50000.00',
        ]);

        $last = $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-10',
            'tipe' => 'DEPOSIT',
            'jumlah' => '30000.00',
        ]);

        $this->service->deleteMutation($middle);

        $this->assertSame('130000.00', $last->fresh()->saldo_kumulatif);
    }

    /**
     * hasSufficientSaldo() harus mengizinkan edit mutasi WITHDRAW yang
     * sudah ada dengan jumlah yang SAMA (tidak boleh salah menolak).
     */
    public function test_has_sufficient_saldo_allows_editing_existing_withdraw_with_same_amount(): void
    {
        $user = User::factory()->create();

        $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '1000000.00',
        ]);

        $withdraw = $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-05',
            'tipe' => 'WITHDRAW',
            'jumlah' => '600000.00',
        ]);

        $this->assertTrue(
            $this->service->hasSufficientSaldo($user, '600000.00', $withdraw->id)
        );
    }

    /**
     * hasSufficientSaldo() harus menolak WITHDRAW yang melebihi saldo
     * saat ini untuk mutasi BARU (bukan edit).
     */
    public function test_has_sufficient_saldo_rejects_new_withdraw_exceeding_balance(): void
    {
        $user = User::factory()->create();

        $this->service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'jumlah' => '500000.00',
        ]);

        $this->assertFalse(
            $this->service->hasSufficientSaldo($user, '600000.00')
        );
    }
}