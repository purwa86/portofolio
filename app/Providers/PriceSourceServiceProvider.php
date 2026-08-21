<?php

namespace App\Providers;

use App\Contracts\PriceSourceInterface;
use App\Services\PriceSource\GoogleSheetsPriceSource;
use Illuminate\Support\ServiceProvider;

class PriceSourceServiceProvider extends ServiceProvider
{
    /**
     * Binding default: GoogleSheetsPriceSource. FetchHargaSahamCommand
     * meng-inject PriceSourceInterface lewat constructor, tidak pernah
     * menyebut nama class konkret (PRD Bab 5.4, Dependency Inversion).
     */
    public function register(): void
    {
        $this->app->bind(PriceSourceInterface::class, GoogleSheetsPriceSource::class);
    }
}