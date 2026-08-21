<?php

namespace App\Observers;

use App\Models\CashMutation;
use App\Models\Dividend;
use App\Models\StockPrice;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PortfolioSummaryService;

/**
 * PortfolioCacheObserver — invalidasi cache Dashboard otomatis setiap
 * kali Transaction, CashMutation, StockPrice, atau Dividend berubah
 * (PRD Bab 5.9: invalidasi manual via Model Observer, karena Cache Tags
 * tidak tersedia tanpa Redis di shared hosting).
 */
class PortfolioCacheObserver
{
    public function __construct(
        private readonly PortfolioSummaryService $summaryService,
    ) {
    }

    public function saved(Transaction|CashMutation|StockPrice|Dividend $model): void
    {
        $this->forgetForModel($model);
    }

    public function deleted(Transaction|CashMutation|StockPrice|Dividend $model): void
    {
        $this->forgetForModel($model);
    }

    /**
     * StockPrice tidak punya user_id langsung (harga bersifat global,
     * bukan per-user), jadi begitu harga berubah, cache SEMUA user
     * di-invalidasi. Untuk model lain, cukup user pemilik data tersebut.
     */
    private function forgetForModel(Transaction|CashMutation|StockPrice|Dividend $model): void
    {
        if ($model instanceof StockPrice) {
            User::all()->each(fn (User $user) => $this->summaryService->forgetCache($user));

            return;
        }

        $user = User::find($model->user_id);

        if ($user) {
            $this->summaryService->forgetCache($user);
        }
    }
}