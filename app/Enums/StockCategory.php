<?php

namespace App\Enums;

enum StockCategory: string
{
    case SAHAM = 'SAHAM';
    case LOGAM_MULIA = 'LOGAM_MULIA';
    case CRYPTO = 'CRYPTO';

    /**
     * Kategori yang harga-nya WAJIB diisi manual dan TIDAK PERNAH
     * di-fetch otomatis lewat GOOGLEFINANCE (PRD Bab 4.3).
     */
    public function isAutoFetchable(): bool
    {
        return $this === self::SAHAM;
    }

    /**
     * Faktor pengali lembar-per-lot untuk kalkulasi nilai uang.
     * Dikonfirmasi user & dibuktikan dari data Google Sheets asli:
     * 1 lot SAHAM di bursa Indonesia = 100 lembar. LOGAM_MULIA & CRYPTO
     * tidak memakai konsep lot bursa — kolom lot pada kedua kategori ini
     * SUDAH merepresentasikan kuantitas asli (mis. 0.01 = 0.01 gram emas),
     * sehingga tidak dikali. Dipusatkan di sini (bukan magic number
     * tersebar, buku Bab Hindari Magic Number) — satu-satunya tempat
     * yang perlu diubah jika suatu saat aturan lot berubah.
     */
    public function lembarPerLot(): int
    {
        return match ($this) {
            self::SAHAM => 100,
            self::LOGAM_MULIA, self::CRYPTO => 1,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SAHAM => 'Saham',
            self::LOGAM_MULIA => 'Logam Mulia',
            self::CRYPTO => 'Aset Crypto',
        };
    }
}