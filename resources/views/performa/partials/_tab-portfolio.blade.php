{{-- Sub view: line chart Portfolio vs IHSG kumulatif (PRD Bab 7.2 Tab
     Portfolio). Data dari BenchmarkSnapshotService::cumulativeSeries(). --}}

<div class="bg-invest-surface border border-invest-border rounded-lg p-6">
    @if (count($benchmarkSeries) > 0)
        <div class="flex items-center gap-4 mb-4 text-sm">
            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-invest-green inline-block"></span> Portfolio</span>
            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-invest-purple inline-block" style="border-top: 2px dashed;"></span> IHSG</span>
            @php
                $lastPortfolio = (float) end($benchmarkSeries)['portfolio_pct'];
                $lastIhsg = (float) end($benchmarkSeries)['ihsg_pct'];
                $alpha = $lastPortfolio - $lastIhsg;
            @endphp
            <span class="ml-auto {{ $alpha >= 0 ? 'text-invest-green' : 'text-invest-red' }} font-semibold">
                Alpha: {{ $alpha >= 0 ? '+' : '' }}{{ number_format($alpha, 2) }}%
            </span>
        </div>

        <div style="height: 320px; position: relative;">
            <canvas id="benchmarkChart"></canvas>
        </div>

        <script>
            (function () {
                const ctx = document.getElementById('benchmarkChart');
                const series = @json($benchmarkSeries);

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: series.map(s => s.tanggal),
                        datasets: [
                            {
                                label: 'Portfolio',
                                data: series.map(s => parseFloat(s.portfolio_pct)),
                                borderColor: '#22c55e',
                                backgroundColor: 'transparent',
                                tension: 0.2,
                                pointRadius: 2,
                            },
                            {
                                label: 'IHSG',
                                data: series.map(s => parseFloat(s.ihsg_pct)),
                                borderColor: '#a855f7',
                                borderDash: [6, 4],
                                backgroundColor: 'transparent',
                                tension: 0.2,
                                pointRadius: 2,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => ctx.dataset.label + ': ' + ctx.parsed.y.toFixed(2) + '%',
                                },
                            },
                        },
                        scales: {
                            y: {
                                ticks: { color: '#8b8b93', callback: (v) => v + '%' },
                                grid: { color: '#2a2a2e' },
                            },
                            x: {
                                ticks: { color: '#8b8b93' },
                                grid: { color: '#2a2a2e' },
                            },
                        },
                    },
                });
            })();
        </script>

        <p class="text-xs text-invest-muted mt-4">
            Menampilkan {{ count($benchmarkSeries) }} titik data sejak {{ $benchmarkSeries[0]['tanggal'] }}.
            Data terkumpul otomatis setiap hari — grafik akan semakin akurat seiring waktu.
        </p>
    @else
        <p class="text-sm text-invest-muted text-center py-12">
            Belum ada data benchmark. Data akan mulai terkumpul otomatis setiap hari jam 18:20 WIB.
        </p>
    @endif
</div>