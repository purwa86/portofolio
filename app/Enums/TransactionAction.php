<?php

namespace App\Enums;

enum TransactionAction: string
{
    case BUY = 'BUY';
    case SELL = 'SELL';

    public function label(): string
    {
        return match ($this) {
            self::BUY => 'Beli',
            self::SELL => 'Jual',
        };
    }
}