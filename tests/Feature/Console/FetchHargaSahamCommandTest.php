<?php

namespace Tests\Feature\Console;

use App\Contracts\PriceSourceInterface;
use App\Enums\StockCategory;
use App\Models\ActivityLog;
use App\Models\Stock;
use App\Models\StockPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakePriceSource;
use Tests\TestCase;

class FetchHargaSahamCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kategori SAHAM harus di-fetch dan harga stock_prices ter-update.
     */
    public function test_saham_category_is_fetched_and_updated(): void
    {
        $stock = Stock::factory()->create([
            'ticker' => 'BBCA',
            'kategori' => StockCategory::SAHAM->value,
        ]);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '9000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now()->subDay(),
        ]);

        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource(['BBCA' => '9500.00'])
        );

        $this->artisan('investtrack:fetch-harga')->assertExitCode(0);

        $this->assertSame('9500.00', $stock->stockPrice()->first()->harga);
    }

    /**
     * Kategori LOGAM_MULIA dan CRYPTO harus SELALU dilewati, tidak pernah
     * di-fetch otomatis (PRD Bab 4.3) — meski ticker-nya kebetulan ada
     * di price source.
     */
    public function test_logam_mulia_and_crypto_categories_are_always_skipped(): void
    {
        $emas = Stock::factory()->create([
            'ticker' => 'LOGAM_MULIA_5GR',
            'kategori' => StockCategory::LOGAM_MULIA->value,
        ]);

        $crypto = Stock::factory()->create([
            'ticker' => 'ASET_CRYPTO_PLUANG',
            'kategori' => StockCategory::CRYPTO->value,
        ]);

        StockPrice::create([
            'stock_id' => $emas->id,
            'harga' => '1200000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now()->subDay(),
        ]);

        StockPrice::create([
            'stock_id' => $crypto->id,
            'harga' => '500000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now()->subDay(),
        ]);

        // Sengaja sediakan harga baru di source untuk kedua ticker ini,
        // untuk membuktikan command TIDAK menyentuhnya sama sekali.
        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource([
                'LOGAM_MULIA_5GR' => '9999999.00',
                'ASET_CRYPTO_PLUANG' => '9999999.00',
            ])
        );

        $this->artisan('investtrack:fetch-harga')->assertExitCode(0);

        $this->assertSame('1200000.00', $emas->stockPrice()->first()->harga);
        $this->assertSame('500000.00', $crypto->stockPrice()->first()->harga);
    }

    /**
     * is_locked_manual = true TIDAK BOLEH ditimpa command (PRD Bab 4.3).
     */
    public function test_locked_manual_price_is_not_overwritten(): void
    {
        $stock = Stock::factory()->create([
            'ticker' => 'BBRI',
            'kategori' => StockCategory::SAHAM->value,
        ]);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '4500.00',
            'is_locked_manual' => true,
            'diperbarui_pada' => now()->subHours(2),
        ]);

        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource(['BBRI' => '4700.00'])
        );

        $this->artisan('investtrack:fetch-harga')->assertExitCode(0);

        $this->assertSame('4500.00', $stock->stockPrice()->first()->harga);
    }

    /**
     * is_locked_manual = false TETAP ditimpa — Sheets tetap sumber utama
     * kecuali eksplisit dikunci (PRD Bab 4.3).
     */
    public function test_unlocked_manual_price_is_overwritten_by_source(): void
    {
        $stock = Stock::factory()->create([
            'ticker' => 'ADRO',
            'kategori' => StockCategory::SAHAM->value,
        ]);

        StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '2000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now()->subHours(5),
        ]);

        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource(['ADRO' => '2100.00'])
        );

        $this->artisan('investtrack:fetch-harga')->assertExitCode(0);

        $this->assertSame('2100.00', $stock->stockPrice()->first()->harga);
    }

    /**
     * Satu ticker tidak ditemukan di price source TIDAK BOLEH membuat
     * command crash — harus lanjut ke ticker berikutnya dan tercatat
     * di activity_logs sebagai warning.
     */
    public function test_ticker_not_found_in_source_does_not_crash_command(): void
    {
        $stockNotFound = Stock::factory()->create([
            'ticker' => 'XXXX',
            'kategori' => StockCategory::SAHAM->value,
        ]);

        $stockFound = Stock::factory()->create([
            'ticker' => 'BMRI',
            'kategori' => StockCategory::SAHAM->value,
        ]);

        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource(['BMRI' => '5500.00'])
        );

        $this->artisan('investtrack:fetch-harga')->assertExitCode(0);

        $this->assertNull($stockNotFound->stockPrice()->first());
        $this->assertSame('5500.00', $stockFound->stockPrice()->first()->harga);

        $this->assertDatabaseHas('activity_logs', [
            'level' => 'warning',
            'fungsi' => 'FetchHargaSahamCommand',
        ]);
    }

    /**
     * Stock baru (belum punya baris di stock_prices sama sekali) harus
     * dibuatkan baris baru, bukan diabaikan.
     */
    public function test_stock_without_existing_price_row_gets_created(): void
    {
        $stock = Stock::factory()->create([
            'ticker' => 'TLKM',
            'kategori' => StockCategory::SAHAM->value,
        ]);

        $this->app->instance(
            PriceSourceInterface::class,
            new FakePriceSource(['TLKM' => '3200.00'])
        );

        $this->artisan('investtrack:fetch-harga')->assertExitCode(0);

        $this->assertNotNull($stock->stockPrice()->first());
        $this->assertSame('3200.00', $stock->stockPrice()->first()->harga);
    }
}