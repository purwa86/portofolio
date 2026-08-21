<?php

namespace Tests\Feature\Observers;

use App\Models\CashMutation;
use App\Models\Stock;
use App\Models\User;
use App\Services\CashMutationService;
use App\Services\CashSummaryService;
use App\Services\PortfolioSummaryService;
use App\Services\PortfolioValuationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioCacheObserverTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Regresi kunci: sebelum observer dipasang, summary() yang sudah
     * di-cache TIDAK berubah meski ada mutasi baru (dibuktikan di
     * PortfolioSummaryServiceTest::test_summary_result_is_cached).
     * Sekarang, dengan observer aktif via CashMutationService (bukan
     * CashMutation::create() langsung), cache HARUS otomatis ter-invalidasi.
     */
    public function test_cache_is_automatically_invalidated_when_cash_mutation_is_recorded(): void
    {
        $user = User::factory()->create();
        $summaryService = app(PortfolioSummaryService::class);

        $firstResult = $summaryService->summary($user);
        $this->assertSame('0.00', $firstResult['modal_bersih']);

        app(CashMutationService::class)->recordMutation([
            'user_id' => $user->id,
            'tanggal' => now(),
            'tipe' => 'DEPOSIT',
            'jumlah' => '5000000.00',
        ]);

        $secondResult = $summaryService->summary($user);

        $this->assertSame('5000000.00', $secondResult['modal_bersih']);
    }

    /**
     * Menghapus mutasi juga harus memicu invalidasi cache.
     */
    public function test_cache_is_invalidated_when_cash_mutation_is_deleted(): void
    {
        $user = User::factory()->create();
        $summaryService = app(PortfolioSummaryService::class);
        $service = app(CashMutationService::class);

        $mutation = $service->recordMutation([
            'user_id' => $user->id,
            'tanggal' => now(),
            'tipe' => 'DEPOSIT',
            'jumlah' => '5000000.00',
        ]);

        $summaryService->summary($user);

        $service->deleteMutation($mutation->fresh());

        $result = $summaryService->summary($user);

        $this->assertSame('0.00', $result['modal_bersih']);
    }
}