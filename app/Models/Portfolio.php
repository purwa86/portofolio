<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Portfolio extends Model
{
    use HasFactory;

    /**
     * Kolom updated_at manual (bukan timestamps standar), lihat migration.
     */
    const UPDATED_AT = 'updated_at';
    const CREATED_AT = null;

    protected $fillable = [
        'stock_id',
        'lot',
        'avg_price',
        'total_invested',
    ];

    protected function casts(): array
    {
        return [
            'lot' => 'decimal:4',
            'avg_price' => 'decimal:2',
            'total_invested' => 'decimal:2',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}