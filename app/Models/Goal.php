<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Goal extends Model
{
    use HasFactory;

    /**
     * user_id TIDAK ada di sini — diisi dari auth()->id() (PRD Bab 5.5).
     */
    protected $fillable = [
        'nama',
        'icon',
        'target_rp',
        'deadline',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'target_rp' => 'decimal:2',
            'deadline' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}