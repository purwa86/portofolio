<?php

namespace App\Enums;

enum PriceSource: string
{
    case GOOGLEFINANCE_SHEET = 'googlefinance_sheet';
    case MANUAL = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::GOOGLEFINANCE_SHEET => 'Google Finance (Sheets)',
            self::MANUAL => 'Input Manual',
        };
    }
}