<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Models\Goal;
use App\Services\GoalsProjectionService;
use App\Services\InvestmentStartDateResolver;
use App\Services\PortfolioSummaryService;
use App\Services\ROECalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function __construct(
        private readonly PortfolioSummaryService $summaryService,
        private readonly ROECalculationService $roeService,
        private readonly GoalsProjectionService $projectionService,
        private readonly InvestmentStartDateResolver $startDateResolver,
    ) {
    }

    public function index(): View
    {
        $user = auth()->user();

        $currentValue = $this->summaryService->summary($user)['total_equity'];

        $tanggalMulai = $this->startDateResolver->resolve($user);
        $annualGrowth = $this->roeService->calculate($user, $tanggalMulai)['roe_annualized'];

        $goals = Goal::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Goal $goal) use ($currentValue, $annualGrowth) {
                return [
                    'goal' => $goal,
                    'progress' => $this->projectionService->progressPercentage($currentValue, (string) $goal->target_rp),
                    'sisa' => $this->projectionService->sisaTarget($currentValue, (string) $goal->target_rp),
                    'is_achieved' => $this->projectionService->isAchieved($currentValue, (string) $goal->target_rp),
                    'estimasi_tahun' => $this->projectionService->estimateYearsToReach(
                        $currentValue,
                        (string) $goal->target_rp,
                        $annualGrowth
                    ),
                    'proyeksi' => $this->projectionService->projectFiveYears($currentValue, $annualGrowth),
                ];
            });

        return view('goals.index', compact('goals', 'currentValue', 'annualGrowth'));
    }

    public function create(): View
    {
        return view('goals.create');
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        $goal = new Goal($request->validated());
        $goal->forceFill(['user_id' => auth()->id()]);
        $goal->save();

        return redirect()
            ->route('goals.index')
            ->with('status', 'Target berhasil ditambahkan.');
    }

    public function edit(Goal $goal): View
    {
        $this->authorizeOwnership($goal);

        return view('goals.edit', compact('goal'));
    }

    public function update(UpdateGoalRequest $request, Goal $goal): RedirectResponse
    {
        $this->authorizeOwnership($goal);

        $goal->update($request->validated());

        return redirect()
            ->route('goals.index')
            ->with('status', 'Target berhasil diperbarui.');
    }

    public function destroy(Goal $goal): RedirectResponse
    {
        $this->authorizeOwnership($goal);

        $goal->delete();

        return redirect()
            ->route('goals.index')
            ->with('status', 'Target berhasil dihapus.');
    }

    private function authorizeOwnership(Goal $goal): void
    {
        abort_unless($goal->user_id === auth()->id(), 403);
    }
}