<?php

use App\Http\Controllers\CashMutationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DividendController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\PerformaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('transactions', TransactionController::class);
    Route::resource('cash-mutations', CashMutationController::class)->except(['show']);
    Route::resource('stocks', StockController::class)->only(['index', 'create', 'store']);
    Route::patch('/stocks/{stock}/price', [StockController::class, 'updatePrice'])->name('stocks.update-price');
    Route::resource('dividends', DividendController::class)->except(['show']);
    Route::resource('goals', GoalController::class)->except(['show']);
    Route::get('/performa', [PerformaController::class, 'index'])->name('performa.index');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});

require __DIR__.'/auth.php';