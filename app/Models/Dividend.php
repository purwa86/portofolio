<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dividend extends Model
{
    use HasFactory;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    /**
     * user_id TIDAK ada di sini — diisi dari auth()->id() (PRD Bab 5.5).
     */
    protected $fillable = [
        'stock_id',
        'tanggal',
        'dps',
        'lot',
        'total_diterima',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'dps' => 'decimal:2',
            'lot' => 'decimal:4',
            'total_diterima' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}