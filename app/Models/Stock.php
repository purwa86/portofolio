<?php

namespace App\Models;

use App\Enums\StockCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Stock extends Model
{
    use HasFactory;

    /**
     * Hanya kolom ini yang boleh diisi secara massal (PRD Bab 5.5).
     * is_custom sengaja TIDAK dimasukkan — hanya diisi lewat service tertentu.
     */
    protected $fillable = [
        'ticker',
        'nama',
        'kategori',
        'sektor',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => StockCategory::class,
            'is_custom' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function portfolio(): HasOne
    {
        return $this->hasOne(Portfolio::class);
    }

    public function stockPrice(): HasOne
    {
        return $this->hasOne(StockPrice::class);
    }

    public function dividends(): HasMany
    {
        return $this->hasMany(Dividend::class);
    }
}