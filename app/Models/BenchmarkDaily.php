<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BenchmarkDaily extends Model
{
    const CREATED_AT = null;
    const UPDATED_AT = null;

    protected $table = 'benchmark_daily';

    protected $fillable = [
        'tanggal',
        'ihsg_close',
        'nav_portfolio',
        'return_portfolio_pct',
        'return_ihsg_pct',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'ihsg_close' => 'decimal:2',
            'nav_portfolio' => 'decimal:2',
            'return_portfolio_pct' => 'decimal:4',
            'return_ihsg_pct' => 'decimal:4',
        ];
    }
}