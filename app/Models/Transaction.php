<?php

namespace App\Models;

use App\Enums\TransactionAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    /**
     * Tabel ini hanya punya created_at (append-only, lihat migration).
     */
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    /**
     * user_id TIDAK ada di sini — selalu diisi dari auth()->id()
     * di controller/service, bukan dari input form (PRD Bab 5.5).
     */
    protected $fillable = [
        'stock_id',
        'tanggal',
        'aksi',
        'lot',
        'harga',
        'fee',
        'total_termasuk_fee',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'aksi' => TransactionAction::class,
            'lot' => 'decimal:4',
            'harga' => 'decimal:2',
            'fee' => 'decimal:2',
            'total_termasuk_fee' => 'decimal:2',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Query Scope untuk transaksi BUY (PRD Bab 5.2).
     */
    public function scopeBuy($query)
    {
        return $query->where('aksi', TransactionAction::BUY->value);
    }

    /**
     * Query Scope untuk transaksi SELL (PRD Bab 5.2).
     */
    public function scopeSell($query)
    {
        return $query->where('aksi', TransactionAction::SELL->value);
    }
}