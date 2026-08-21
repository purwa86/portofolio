<?php

namespace App\Console\Commands;

use App\Contracts\PriceSourceInterface;
use App\Enums\ActivityLogLevel;
use App\Enums\PriceSource;
use App\Models\ActivityLog;
use App\Models\Stock;
use Illuminate\Console\Command;

/**
 * Artisan Command murni — TANPA Job/Queue class, sesuai keputusan
 * arsitektur karena shared hosting tidak menyediakan queue worker
 * persisten (PRD Bab 5.9). Dijalankan sinkron oleh Laravel Scheduler
 * lewat 1 baris cron (PRD Bab 5.9 & 11.2).
 */
class FetchHargaSahamCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'investtrack:fetch-harga';

    /**
     * The console command description.
     */
    protected $description = 'Ambil harga saham terbaru dari price source dan perbarui stock_prices';

    private const LOG_CONTEXT = 'FetchHargaSahamCommand';

    public function __construct(
        private readonly PriceSourceInterface $priceSource,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        // Kategori LOGAM_MULIA & CRYPTO SELALU dilewati (PRD Bab 4.3) —
        // format "IDX:TICKER" GOOGLEFINANCE tidak berlaku untuk aset ini.
        $stocks = Stock::query()
            ->with('stockPrice')
            ->get()
            ->filter(fn (Stock $stock) => $stock->kategori->isAutoFetchable());

        if ($stocks->isEmpty()) {
            $this->info('Tidak ada ticker berkategori SAHAM untuk di-fetch.');

            return self::SUCCESS;
        }

        $prices = $this->priceSource->getAllPrices();

        $updated = 0;
        $skippedLocked = 0;
        $skippedNotFound = 0;

        foreach ($stocks as $stock) {
            $result = $this->processStock($stock, $prices);

            match ($result) {
                'updated' => $updated++,
                'locked' => $skippedLocked++,
                'not_found' => $skippedNotFound++,
            };
        }

        $summary = "Update: {$updated}, Dikunci: {$skippedLocked}, Tidak ditemukan: {$skippedNotFound}";

        ActivityLog::record(
            ActivityLogLevel::INFO,
            self::LOG_CONTEXT,
            'Job fetch harga saham selesai',
            $summary
        );

        $this->info($summary);

        return self::SUCCESS;
    }

    /**
     * Proses satu stock. Return string status supaya bisa dihitung
     * di ringkasan tanpa side-effect tersembunyi.
     */
    private function processStock(Stock $stock, array $prices): string
    {
        $stockPrice = $stock->stockPrice;

        // Harga dikunci manual — job harian TIDAK BOLEH menimpanya (PRD Bab 4.3).
        if ($stockPrice && $stockPrice->is_locked_manual) {
            return 'locked';
        }

        $hargaBaru = $prices[$stock->ticker] ?? null;

        if ($hargaBaru === null) {
            ActivityLog::record(
                ActivityLogLevel::WARNING,
                self::LOG_CONTEXT,
                "Ticker {$stock->ticker} tidak ditemukan di price source",
            );

            return 'not_found';
        }

        // Sheets tetap sumber utama — menimpa harga manual yang tidak
        // dikunci (PRD Bab 4.3), sumber ditulis eksplisit lewat forceFill
        // karena kolom 'sumber' sengaja tidak ada di $fillable (Bab 5.5).
        if ($stockPrice) {
            $stockPrice->forceFill([
                'harga' => $hargaBaru,
                'sumber' => PriceSource::GOOGLEFINANCE_SHEET->value,
                'diperbarui_pada' => now(),
            ])->save();
        } else {
            $stock->stockPrice()->create([
                'harga' => $hargaBaru,
                'is_locked_manual' => false,
                'diperbarui_pada' => now(),
            ])->forceFill([
                'sumber' => PriceSource::GOOGLEFINANCE_SHEET->value,
            ])->save();
        }

        return 'updated';
    }
}