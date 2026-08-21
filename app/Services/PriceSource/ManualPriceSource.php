<?php

namespace App\Services\PriceSource;

use App\Contracts\PriceSourceInterface;
use App\Models\Stock;
use App\Models\StockPrice;

/**
 * ManualPriceSource — implementasi PriceSourceInterface yang membaca
 * harga hasil edit manual pengguna, disimpan di tabel stock_prices
 * dengan sumber='manual' (PRD Bab 5.4).
 */
class ManualPriceSource implements PriceSourceInterface
{
    public function getPrice(string $ticker): ?string
    {
        $stock = Stock::where('ticker', $ticker)->with('stockPrice')->first();

        if (! $stock || ! $stock->stockPrice) {
            return null;
        }

        return (string) $stock->stockPrice->harga;
    }

    /**
     * @return array<string, string>
     */
    public function getAllPrices(): array
    {
        return StockPrice::with('stock')
            ->get()
            ->filter(fn (StockPrice $sp) => $sp->stock !== null)
            ->mapWithKeys(fn (StockPrice $sp) => [$sp->stock->ticker => (string) $sp->harga])
            ->toArray();
    }
}