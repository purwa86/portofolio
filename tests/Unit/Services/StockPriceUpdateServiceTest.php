<?php

namespace Tests\Unit\Services;

use App\Enums\PriceSource;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Services\StockPriceUpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockPriceUpdateServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockPriceUpdateService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new StockPriceUpdateService();
    }

    /**
     * Stock yang belum punya baris stock_prices sama sekali harus
     * dibuatkan baris baru, dengan sumber selalu 'manual' meskipun
     * kolom itu di-guard dari $fillable (PRD Bab 5.5).
     */
    public function test_creates_new_price_row_with_manual_source(): void
    {
        $stock = Stock::factory()->create();

        $result = $this->service->updateManualPrice($stock, '9500.00', false);

        $this->assertSame('9500.00', $result->harga);
        $this->assertSame(PriceSource::MANUAL, $result->sumber);
        $this->assertFalse($result->is_locked_manual);
    }

    /**
     * Stock yang sudah punya harga (mis. dari job otomatis) harus
     * ditimpa, sumber-nya berubah jadi 'manual' meskipun sebelumnya
     * 'googlefinance_sheet'.
     */
    public function test_overwrites_existing_price_and_marks_source_as_manual(): void
    {
        $stock = Stock::factory()->create();

        $price = StockPrice::create([
            'stock_id' => $stock->id,
            'harga' => '9000.00',
            'is_locked_manual' => false,
            'diperbarui_pada' => now()->subDay(),
        ]);
        $price->forceFill(['sumber' => 'googlefinance_sheet'])->save();

        $result = $this->service->updateManualPrice($stock, '9700.00', true);

        $this->assertSame('9700.00', $result->harga);
        $this->assertSame(PriceSource::MANUAL, $result->sumber);
        $this->assertTrue($result->is_locked_manual);
    }
}