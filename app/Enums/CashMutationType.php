<?php

namespace App\Enums;

enum CashMutationType: string
{
    case DEPOSIT = 'DEPOSIT';
    case WITHDRAW = 'WITHDRAW';

    public function label(): string
    {
        return match ($this) {
            self::DEPOSIT => 'Setor',
            self::WITHDRAW => 'Tarik',
        };
    }
}