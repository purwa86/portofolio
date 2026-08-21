<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockRequest;
use App\Http\Requests\UpdateStockPriceRequest;
use App\Models\Stock;
use App\Services\StockPriceUpdateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(
        private readonly StockPriceUpdateService $priceUpdateService,
    ) {
    }

    /**
     * Daftar saham dengan harga terkini (eager load, hindari N+1,
     * PRD Bab 5.8).
     */
    public function index(): View
    {
        $stocks = Stock::with('stockPrice')
            ->orderBy('ticker')
            ->paginate(20);

        return view('stocks.index', compact('stocks'));
    }

    public function create(): View
    {
        return view('stocks.create');
    }

    /**
     * Ticker ditambahkan manual oleh user (PRD Bab 6.2), is_custom
     * TIDAK di $fillable — sengaja di-forceFill eksplisit di sini,
     * bukan lolos dari input form (PRD Bab 5.5).
     */
    public function store(StoreStockRequest $request): RedirectResponse
    {
        $stock = new Stock($request->validated());
        $stock->forceFill(['is_custom' => true]);
        $stock->save();

        return redirect()
            ->route('stocks.index')
            ->with('status', "Saham {$stock->ticker} berhasil ditambahkan.");
    }

    /**
     * Aksi "Edit Harga" per ticker (PRD Bab 4.3 & 7.1).
     */
    public function updatePrice(UpdateStockPriceRequest $request, Stock $stock): RedirectResponse
    {
        $this->priceUpdateService->updateManualPrice(
            $stock,
            (string) $request->validated('harga'),
            (bool) $request->validated('is_locked_manual')
        );

        return redirect()
            ->route('stocks.index')
            ->with('status', "Harga {$stock->ticker} berhasil diperbarui.");
    }
}