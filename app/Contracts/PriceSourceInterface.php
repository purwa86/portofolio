<?php

namespace App\Contracts;

/**
 * PriceSourceInterface — Dependency Inversion Principle (PRD Bab 5.4).
 * FetchHargaSahamCommand bergantung pada interface ini, bukan pada
 * implementasi konkret. Kalau kuota Google Sheets bermasalah, cukup
 * buat implementasi baru tanpa mengubah command.
 */
interface PriceSourceInterface
{
    /**
     * Ambil harga satu ticker. Return null jika ticker tidak ditemukan
     * atau sumber data gagal diakses (BUKAN exception, supaya command
     * pemanggil bisa melanjutkan ke ticker berikutnya tanpa crash).
     */
    public function getPrice(string $ticker): ?string;

    /**
     * Ambil seluruh harga sekaligus dalam satu panggilan (lebih efisien
     * dibanding getPrice() dipanggil berulang per ticker).
     *
     * @return array<string, string> [ticker => harga]
     */
    public function getAllPrices(): array;
}