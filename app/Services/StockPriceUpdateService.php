<?php

namespace App\Services;

use App\Enums\PriceSource;
use App\Models\Stock;
use App\Models\StockPrice;

/**
 * StockPriceUpdateService — menangani aksi "Edit Harga" manual dari UI
 * (PRD Bab 4.3 & 7.1). Selalu menandai sumber='manual' dan memperbarui
 * diperbarui_pada, konsisten dengan proteksi mass-assignment PRD Bab 5.5
 * (kolom 'sumber' sengaja tidak di $fillable StockPrice).
 */
class StockPriceUpdateService
{
    public function updateManualPrice(Stock $stock, string $harga, bool $isLockedManual): StockPrice
    {
        $stockPrice = $stock->stockPrice()->first();

        if ($stockPrice) {
            $stockPrice->forceFill([
                'harga' => $harga,
                'sumber' => PriceSource::MANUAL->value,
                'is_locked_manual' => $isLockedManual,
                'diperbarui_pada' => now(),
            ])->save();

            return $stockPrice;
        }

        $stockPrice = $stock->stockPrice()->create([
            'harga' => $harga,
            'is_locked_manual' => $isLockedManual,
            'diperbarui_pada' => now(),
        ]);

        $stockPrice->forceFill([
            'sumber' => PriceSource::MANUAL->value,
        ])->save();

        return $stockPrice;
    }
}