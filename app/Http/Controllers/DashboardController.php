<?php

namespace App\Http\Controllers;

use App\Services\InvestmentStartDateResolver;
use App\Services\PortfolioSummaryService;
use App\Services\PortfolioValuationService;
use App\Services\ROECalculationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PortfolioSummaryService $summaryService,
        private readonly ROECalculationService $roeService,
        private readonly PortfolioValuationService $valuationService,
        private readonly InvestmentStartDateResolver $startDateResolver,
    ) {
    }

    public function index(Request $request): View
    {
        $user = auth()->user();

        $summary = $this->summaryService->summary($user);

        $tanggalMulai = $this->startDateResolver->resolve($user);
        $roe = $this->roeService->calculate($user, $tanggalMulai);

        $sortBy = $request->query('sort', 'pnl_percentage');
        $holdings = $this->valuationService->holdings($sortBy);

        $allocationChart = $this->buildAllocationChartData($holdings);

        return view('dashboard', compact('summary', 'roe', 'holdings', 'sortBy', 'allocationChart'));
    }

    /**
     * Transformasi murni tampilan (bukan logic bisnis baru) — mengubah
     * array holdings yang sudah ada jadi format labels/data/persentase
     * siap pakai Chart.js. Diurutkan berdasarkan market_value terbesar
     * supaya alokasi paling dominan tampil paling awal di donut chart.
     *
     * @return array{labels: array<int, string>, values: array<int, string>, percentages: array<int, string>}
     */
    private function buildAllocationChartData(array $holdings): array
    {
        $totalMarketValue = array_reduce(
            $holdings,
            fn ($carry, $h) => bcadd($carry, $h['market_value'], 2),
            '0'
        );

        $sorted = $holdings;
        usort($sorted, fn ($a, $b) => bccomp($b['market_value'], $a['market_value'], 2));

        $labels = [];
        $values = [];
        $percentages = [];

        foreach ($sorted as $holding) {
            $labels[] = $holding['stock']->ticker;
            $values[] = $holding['market_value'];

            $percentage = bccomp($totalMarketValue, '0', 10) === 0
                ? '0.00'
                : bcmul(bcdiv($holding['market_value'], $totalMarketValue, 10), '100', 2);

            $percentages[] = $percentage;
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'percentages' => $percentages,
        ];
    }
}