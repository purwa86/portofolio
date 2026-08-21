<?php

namespace App\Http\Requests\Concerns;

trait HasTransactionRules
{
    /**
     * Rules dasar yang sama persis dipakai Store maupun Update
     * (DRY — buku Bab Konsep DRY & Form Request untuk Validasi Modular).
     */
    protected function baseTransactionRules(): array
    {
        return [
            'stock_id' => ['required', 'integer', 'exists:stocks,id'],
            'tanggal' => ['required', 'date'],
            'aksi' => ['required', 'in:BUY,SELL'],
            'lot' => ['required', 'numeric', 'gt:0'],
            'harga' => ['required', 'numeric', 'gt:0'],
            'fee' => ['nullable', 'numeric', 'gte:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function transactionAttributes(): array
    {
        return [
            'stock_id' => 'saham/aset',
            'tanggal' => 'tanggal transaksi',
            'aksi' => 'aksi (beli/jual)',
            'lot' => 'jumlah lot',
            'harga' => 'harga eksekusi',
            'fee' => 'biaya transaksi',
        ];
    }
}