<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    protected $fillable = [
        'key',
        'value',
        'keterangan',
    ];

    /**
     * Helper statis untuk baca-tulis konfigurasi tanpa perlu query manual
     * di banyak tempat (DRY — buku Bab Konsep DRY).
     */
    public static function getValue(string $key): ?string
    {
        return static::where('key', $key)->value('value');
    }

    public static function setValue(string $key, string $value, ?string $keterangan = null): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'keterangan' => $keterangan]
        );
    }
}