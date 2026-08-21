{{-- Sub view: grafik bar (total dividen) + line (growth%) per tahun
     (PRD Bab 7.3). Data dari DividendSummaryService::yearlyBreakdown(). --}}

<div class="bg-invest-surface border border-invest-border rounded-lg p-6 mb-6">
    <h3 class="text-lg font-semibold text-invest-text mb-4">Dividen per Tahun</h3>

    @if (count($yearlyChart) > 0)
        <div style="height: 280px; position: relative;">
            <canvas id="dividendYearlyChart"></canvas>
        </div>

        <script>
            (function () {
                const ctx = document.getElementById('dividendYearlyChart');
                const growthData = @json(array_map(
                    fn ($row) => $row['growth_percentage'] === null ? null : (float) $row['growth_percentage'],
                    $yearlyChart
                ));

                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: @json(array_column($yearlyChart, 'year')),
                        datasets: [
                            {
                                type: 'bar',
                                label: 'Total Dividen (Rp)',
                                data: @json(array_map('floatval', array_column($yearlyChart, 'total'))),
                                backgroundColor: '#f59e0b',
                                yAxisID: 'y',
                            },
                            {
                                type: 'line',
                                label: 'Growth (%)',
                                data: growthData,
                                borderColor: '#22c55e',
                                backgroundColor: '#22c55e',
                                tension: 0.3,
                                yAxisID: 'y1',
                                spanGaps: true,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            y: {
                                type: 'linear',
                                position: 'left',
                                ticks: { color: '#8b8b93' },
                                grid: { color: '#2a2a2e' },
                            },
                            y1: {
                                type: 'linear',
                                position: 'right',
                                ticks: { color: '#8b8b93', callback: (v) => v + '%' },
                                grid: { drawOnChartArea: false },
                            },
                            x: {
                                ticks: { color: '#8b8b93' },
                                grid: { color: '#2a2a2e' },
                            },
                        },
                        plugins: {
                            legend: { labels: { color: '#f4f4f5' } },
                        },
                    },
                });
            })();
        </script>
    @else
        <p class="text-sm text-invest-muted text-center py-8">Belum ada data dividen untuk ditampilkan.</p>
    @endif
</div>