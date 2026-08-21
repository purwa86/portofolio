<?php

namespace App\Models;

use App\Enums\PriceSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockPrice extends Model
{
    use HasFactory;

    /**
     * Tidak ada created_at/updated_at standar — kolom waktu tunggal
     * `diperbarui_pada` yang punya makna bisnis eksplisit.
     */
    const CREATED_AT = null;
    const UPDATED_AT = null;

    /**
     * `sumber` sengaja TIDAK ada di sini (PRD Bab 5.5).
     * Diisi lewat forceFill() atau assignment eksplisit di service,
     * tidak pernah lewat create()/update() dengan input form biasa.
     */
    protected $fillable = [
        'stock_id',
        'harga',
        'is_locked_manual',
        'diperbarui_pada',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'sumber' => PriceSource::class,
            'is_locked_manual' => 'boolean',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}