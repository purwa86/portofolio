<?php

namespace Tests\Feature\Console;

use App\Contracts\PriceSourceInterface;
use App\Models\BenchmarkDaily;
use App\Models\CashMutation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakePriceSource;
use Tests\TestCase;

class SnapshotBenchmarkCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_snapshot_for_first_user(): void
    {
        $user = User::factory()->create();

        CashMutation::factory()->for($user)->create([
            'tanggal' => '2026-01-01', 'tipe' => 'DEPOSIT',
            'jumlah' => '10000000.00', 'saldo_kumulatif' => '10000000.00',
        ]);

        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource(['IHSG' => '7200.00'])
        );

        $this->artisan('investtrack:snapshot-benchmark')->assertExitCode(0);

        $this->assertDatabaseCount('benchmark_daily', 1);
        $this->assertDatabaseHas('benchmark_daily', [
            'nav_portfolio' => '10000000.00',
        ]);
    }

    public function test_command_does_not_crash_when_no_user_exists(): void
    {
        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource(['IHSG' => '7200.00'])
        );

        $this->artisan('investtrack:snapshot-benchmark')->assertExitCode(0);

        $this->assertDatabaseCount('benchmark_daily', 0);
    }
}