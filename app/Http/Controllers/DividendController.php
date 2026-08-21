<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDividendRequest;
use App\Http\Requests\UpdateDividendRequest;
use App\Models\Dividend;
use App\Models\Stock;
use App\Services\DividendService;
use App\Services\DividendSummaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DividendController extends Controller
{
    public function __construct(
        private readonly DividendService $dividendService,
        private readonly DividendSummaryService $summaryService,
    ) {
    }

    public function index(Request $request): View
    {
        $user = auth()->user();
        $summary = $this->summaryService->summary($user);
        $yearlyChart = $this->summaryService->yearlyBreakdown($user);

        $year = $request->query('year');

        $dividends = Dividend::with('stock')
            ->where('user_id', $user->id)
            ->when($year, fn ($query) => $query->whereYear('tanggal', $year))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $availableYears = Dividend::where('user_id', $user->id)
            ->selectRaw('DISTINCT YEAR(tanggal) as year')
            ->orderByDesc('year')
            ->pluck('year');

        return view('dividends.index', compact(
            'summary', 'dividends', 'availableYears', 'year', 'yearlyChart'
        ));
    }

    public function create(): View
    {
        $stocks = Stock::with('portfolio')->orderBy('ticker')->get();

        return view('dividends.create', compact('stocks'));
    }

    public function store(StoreDividendRequest $request): RedirectResponse
    {
        $this->dividendService->recordDividend([
            ...$request->validated(),
            'user_id' => auth()->id(),
        ]);

        return redirect()
            ->route('dividends.index')
            ->with('status', 'Dividen berhasil dicatat.');
    }

    public function edit(Dividend $dividend): View
    {
        $this->authorizeOwnership($dividend);

        $stocks = Stock::with('portfolio')->orderBy('ticker')->get();

        return view('dividends.edit', compact('dividend', 'stocks'));
    }

    public function update(UpdateDividendRequest $request, Dividend $dividend): RedirectResponse
    {
        $this->authorizeOwnership($dividend);

        $this->dividendService->updateDividend($dividend, $request->validated());

        return redirect()
            ->route('dividends.index')
            ->with('status', 'Dividen berhasil diperbarui.');
    }

    public function destroy(Dividend $dividend): RedirectResponse
    {
        $this->authorizeOwnership($dividend);

        $this->dividendService->deleteDividend($dividend);

        return redirect()
            ->route('dividends.index')
            ->with('status', 'Dividen berhasil dihapus.');
    }

    private function authorizeOwnership(Dividend $dividend): void
    {
        abort_unless($dividend->user_id === auth()->id(), 403);
    }
}