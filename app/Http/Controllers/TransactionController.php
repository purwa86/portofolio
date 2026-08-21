<?php

namespace App\Http\Controllers;

use App\Enums\TransactionAction;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Stock;
use App\Models\Transaction;
use App\Services\TransactionFifoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionFifoService $fifoService,
    ) {
    }

    public function index(): View
    {
        $transactions = Transaction::with('stock')
            ->where('user_id', auth()->id())
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15);

        return view('transactions.index', compact('transactions'));
    }

    public function create(): View
    {
        $stocks = Stock::orderBy('ticker')->get();

        return view('transactions.create', compact('stocks'));
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $stock = Stock::findOrFail($validated['stock_id']);
        $aksi = TransactionAction::from($validated['aksi']);

        $totalTermasukFee = $this->calculateTotalTermasukFee(
            $stock,
            (string) $validated['lot'],
            (string) $validated['harga'],
            (string) ($validated['fee'] ?? 0),
            $aksi
        );

        $this->fifoService->recordTransaction([
            ...$validated,
            'user_id' => auth()->id(),
            'total_termasuk_fee' => $totalTermasukFee,
        ]);

        // Kalau dikirim dari quick-form halaman Kas, kembali ke sana
        // supaya riwayat langsung terlihat, bukan pindah ke halaman
        // Transaksi terpisah (konsisten dengan referensi visual user).
        $redirectRoute = $request->input('return_to') === 'kas'
            ? 'cash-mutations.index'
            : 'transactions.index';

        return redirect()
            ->route($redirectRoute)
            ->with('status', 'Transaksi berhasil dicatat.');
    }

    public function show(Transaction $transaction): View
    {
        $this->authorizeOwnership($transaction);

        $transaction->load('stock');

        $sellDetail = $this->fifoService->realizedGainForTransaction($transaction);

        return view('transactions.show', compact('transaction', 'sellDetail'));
    }

    public function edit(Transaction $transaction): View
    {
        $this->authorizeOwnership($transaction);

        $stocks = Stock::orderBy('ticker')->get();

        return view('transactions.edit', compact('transaction', 'stocks'));
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeOwnership($transaction);

        $validated = $request->validated();
        $stock = Stock::findOrFail($validated['stock_id']);
        $aksi = TransactionAction::from($validated['aksi']);

        $totalTermasukFee = $this->calculateTotalTermasukFee(
            $stock,
            (string) $validated['lot'],
            (string) $validated['harga'],
            (string) ($validated['fee'] ?? 0),
            $aksi
        );

        $this->fifoService->updateTransaction($transaction, [
            ...$validated,
            'total_termasuk_fee' => $totalTermasukFee,
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorizeOwnership($transaction);

        $this->fifoService->deleteTransaction($transaction);

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transaksi berhasil dihapus.');
    }

    private function calculateTotalTermasukFee(
        Stock $stock,
        string $lot,
        string $harga,
        string $fee,
        TransactionAction $aksi
    ): string {
        $multiplier = (string) $stock->kategori->lembarPerLot();
        $nilaiTransaksi = bcmul(bcmul($lot, $harga, 10), $multiplier, 2);

        return $aksi === TransactionAction::BUY
            ? bcadd($nilaiTransaksi, $fee, 2)
            : bcsub($nilaiTransaksi, $fee, 2);
    }

    private function authorizeOwnership(Transaction $transaction): void
    {
        abort_unless($transaction->user_id === auth()->id(), 403);
    }
}