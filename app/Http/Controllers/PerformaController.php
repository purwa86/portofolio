<?php

namespace App\Http\Controllers;

use App\Services\BenchmarkSnapshotService;
use App\Services\InvestmentStartDateResolver;
use App\Services\ROECalculationService;
use App\Services\TradeStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerformaController extends Controller
{
    public function __construct(
        private readonly TradeStatsService $tradeStatsService,
        private readonly ROECalculationService $roeService,
        private readonly InvestmentStartDateResolver $startDateResolver,
        private readonly BenchmarkSnapshotService $benchmarkService,
    ) {
    }

    public function index(Request $request): View
    {
        $user = auth()->user();
        $tab = $request->query('tab', 'portfolio');

        $benchmarkSeries = $tab === 'portfolio' ? $this->benchmarkService->cumulativeSeries() : null;

        $tradeStats = $tab === 'trade' ? $this->tradeStatsService->stats($user) : null;

        $modalBreakdown = $tab === 'modal'
            ? $this->roeService->calculate($user, $this->startDateResolver->resolve($user))
            : null;

        return view('performa.index', compact('tab', 'tradeStats', 'modalBreakdown', 'benchmarkSeries'));
    }
}