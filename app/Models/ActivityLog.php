<?php

namespace App\Models;

use App\Enums\ActivityLogLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    const CREATED_AT = null;
    const UPDATED_AT = null;

    protected $fillable = [
        'timestamp',
        'level',
        'fungsi',
        'pesan',
        'detail',
    ];

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
            'level' => ActivityLogLevel::class,
        ];
    }

    /**
     * Helper statis supaya pemanggilan logging singkat & konsisten
     * di seluruh service/command (DRY — buku Bab Konsep DRY).
     */
    public static function record(ActivityLogLevel $level, string $fungsi, string $pesan, ?string $detail = null): self
    {
        return self::create([
            'timestamp' => now(),
            'level' => $level->value,
            'fungsi' => $fungsi,
            'pesan' => $pesan,
            'detail' => $detail,
        ]);
    }
}