<?php

namespace Tests\Unit\Services;

use App\Models\CashMutation;
use App\Models\User;
use App\Services\InvestmentStartDateResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestmentStartDateResolverTest extends TestCase
{
    use RefreshDatabase;

    private InvestmentStartDateResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new InvestmentStartDateResolver();
    }

    public function test_returns_now_when_user_has_no_deposit(): void
    {
        $user = User::factory()->create();

        $result = $this->resolver->resolve($user);

        $this->assertTrue($result->isToday());
    }

    public function test_returns_earliest_manual_deposit_date(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-03-01',
            'tipe' => 'DEPOSIT',
            'saldo_kumulatif' => '1000000.00',
        ]);

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-15',
            'tipe' => 'DEPOSIT',
            'saldo_kumulatif' => '500000.00',
        ]);

        $result = $this->resolver->resolve($user);

        $this->assertSame('2026-01-15', $result->format('Y-m-d'));
    }

    /**
     * Mutasi DEPOSIT otomatis (dari SELL) TIDAK BOLEH dihitung sebagai
     * tanggal mulai investasi — hanya deposit manual dari saku user
     * yang relevan (konsisten dengan CashSummaryService::modalDisetor()).
     */
    public function test_ignores_auto_generated_deposit_from_sell_transaction(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-02-01',
            'tipe' => 'DEPOSIT',
            'saldo_kumulatif' => '1000000.00',
        ]);

        $autoMutation = CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01',
            'tipe' => 'DEPOSIT',
            'saldo_kumulatif' => '500000.00',
        ]);
        $autoMutation->forceFill([
            'source_type' => 'App\\Models\\Transaction',
            'source_id' => 1,
        ])->save();

        $result = $this->resolver->resolve($user);

        $this->assertSame('2026-02-01', $result->format('Y-m-d'));
    }

        /**
     * Konfigurasi manual di tabel configurations HARUS diprioritaskan
     * di atas deteksi otomatis dari deposit pertama (PRD Bab 6.10).
     */
    public function test_manual_configuration_overrides_auto_detected_deposit(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-02-01',
            'tipe' => 'DEPOSIT',
            'saldo_kumulatif' => '1000000.00',
        ]);

        \App\Models\Configuration::setValue(
            \App\Services\InvestmentStartDateResolver::CONFIG_KEY,
            '2025-06-01'
        );

        $result = $this->resolver->resolve($user);

        $this->assertSame('2025-06-01', $result->format('Y-m-d'));
    }
}