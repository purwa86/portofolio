<?php

namespace App\Providers;

use App\Models\CashMutation;
use App\Models\Dividend;
use App\Models\StockPrice;
use App\Models\Transaction;
use App\Observers\PortfolioCacheObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Invalidasi cache Dashboard otomatis setiap kali data yang
        // memengaruhi Portfolio Summary berubah (PRD Bab 5.9).
        Transaction::observe(PortfolioCacheObserver::class);
        CashMutation::observe(PortfolioCacheObserver::class);
        StockPrice::observe(PortfolioCacheObserver::class);
        Dividend::observe(PortfolioCacheObserver::class);
    }
}