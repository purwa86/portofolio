<?php

namespace App\Services\PriceSource;

use App\Contracts\PriceSourceInterface;
use App\Enums\ActivityLogLevel;
use App\Models\ActivityLog;
use Google\Client as GoogleClient;
use Google\Service\Sheets;
use Throwable;

/**
 * GoogleSheetsPriceSource — implementasi PriceSourceInterface yang membaca
 * dari Google Sheets API v4 (PRD Bab 4.3), read-only via service account.
 *
 * Disesuaikan dengan struktur sheet "Database Investasi" milik user:
 * - Tab PORTOFOLIO: kolom B=Ticker, F=Last_Price -> harga saham.
 * - Tab KONFIGURASI: key-value store, baris dengan Key='ihsg_last_price'
 *   -> harga IHSG.
 *
 * PERINGATAN: kelas ini BELUM diverifikasi terhadap Google Sheets API
 * sungguhan dari sisi Claude (tidak ada akses kredensial/jaringan ke
 * Google API di environment pengembangan). Struktur mengikuti dokumentasi
 * resmi google/apiclient v2, tapi WAJIB diuji manual oleh user setelah
 * setup credential & sharing sheet selesai — lihat instruksi setup.
 *
 * valueRenderOption UNFORMATTED_VALUE dipakai agar Sheets API
 * mengembalikan angka mentah (float), bukan string terformat lokal
 * Indonesia (mis. "6.394,13") yang rawan salah parse.
 */
class GoogleSheetsPriceSource implements PriceSourceInterface
{
    private const LOG_CONTEXT = 'GoogleSheetsPriceSource';
    private const CONFIG_KEY_IHSG = 'ihsg_last_price';

    private ?Sheets $service = null;

    public function getPrice(string $ticker): ?string
    {
        if ($ticker === 'IHSG') {
            return $this->getIhsgFromConfig();
        }

        $prices = $this->getAllPrices();

        return $prices[$ticker] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function getAllPrices(): array
    {
        try {
            $service = $this->resolveService();
            $spreadsheetId = config('services.google_sheets.spreadsheet_id');
            $sheetName = config('services.google_sheets.portfolio_sheet', 'PORTOFOLIO');

            // Kolom B=Ticker, F=Last_Price, mulai baris 2 (baris 1 header).
            $range = "{$sheetName}!B2:F";

            $response = $service->spreadsheets_values->get($spreadsheetId, $range, [
                'valueRenderOption' => 'UNFORMATTED_VALUE',
            ]);

            $rows = $response->getValues() ?? [];

            $prices = [];
            foreach ($rows as $row) {
                $ticker = trim((string) ($row[0] ?? ''));
                // Kolom F adalah index ke-4 relatif dari B (B,C,D,E,F = 0,1,2,3,4).
                $lastPrice = $row[4] ?? null;

                if ($ticker === '' || $lastPrice === null) {
                    continue;
                }

                $prices[$ticker] = (string) $lastPrice;
            }

            return $prices;
        } catch (Throwable $e) {
            ActivityLog::record(
                ActivityLogLevel::ERROR,
                self::LOG_CONTEXT,
                'Gagal mengambil data harga saham dari Google Sheets API',
                $e->getMessage()
            );

            return [];
        }
    }

    /**
     * Baca harga IHSG dari tab KONFIGURASI (key-value store), mencari
     * baris dengan Key='ihsg_last_price' lalu mengambil kolom Value.
     */
    private function getIhsgFromConfig(): ?string
    {
        try {
            $service = $this->resolveService();
            $spreadsheetId = config('services.google_sheets.spreadsheet_id');
            $sheetName = config('services.google_sheets.config_sheet', 'KONFIGURASI');

            $range = "{$sheetName}!A2:B";

            $response = $service->spreadsheets_values->get($spreadsheetId, $range, [
                'valueRenderOption' => 'UNFORMATTED_VALUE',
            ]);

            $rows = $response->getValues() ?? [];

            foreach ($rows as $row) {
                $key = trim((string) ($row[0] ?? ''));

                if ($key === self::CONFIG_KEY_IHSG) {
                    $value = $row[1] ?? null;

                    return $value !== null ? (string) $value : null;
                }
            }

            ActivityLog::record(
                ActivityLogLevel::WARNING,
                self::LOG_CONTEXT,
                "Key '".self::CONFIG_KEY_IHSG."' tidak ditemukan di tab KONFIGURASI"
            );

            return null;
        } catch (Throwable $e) {
            ActivityLog::record(
                ActivityLogLevel::ERROR,
                self::LOG_CONTEXT,
                'Gagal mengambil harga IHSG dari Google Sheets API',
                $e->getMessage()
            );

            return null;
        }
    }

    private function resolveService(): Sheets
    {
        if ($this->service !== null) {
            return $this->service;
        }

        $client = new GoogleClient();
        $client->setApplicationName('InvestTrack');
        $client->setScopes([Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(config('services.google_sheets.credentials_path'));

        return $this->service = new Sheets($client);
    }
}