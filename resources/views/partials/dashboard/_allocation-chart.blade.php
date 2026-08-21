{{-- Sub view: donut chart alokasi portofolio (PRD Bab 7.2 Tab Portfolio,
     ditampilkan di Dashboard bersama holdings list). Data dari
     PortfolioValuationService::holdings() yang sudah teruji — sub-view
     ini murni presentasi, tidak menghitung apa pun. --}}

<div class="bg-invest-surface border border-invest-border rounded-lg p-6 mb-6">
    <h3 class="text-lg font-semibold text-invest-text mb-4">Alokasi Portofolio</h3>

    @if (count($allocationChart['labels']) > 0)
        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div style="height: 220px; width: 220px; position: relative;" class="shrink-0">
                <canvas id="allocationChart"></canvas>
            </div>
            <div class="flex-1 w-full space-y-2 max-h-64 overflow-y-auto">
                @foreach ($allocationChart['labels'] as $index => $label)
                    <div class="flex items-center justify-between text-sm">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full" style="background-color: {{ $chartColors[$index % count($chartColors)] ?? '#8b8b93' }}"></span>
                            <span class="text-invest-text">{{ $label }}</span>
                        </div>
                        <span class="text-invest-muted">{{ $allocationChart['percentages'][$index] }}%</span>
                    </div>
                @endforeach
            </div>
        </div>

        <script>
            (function () {
                const ctx = document.getElementById('allocationChart');
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: @json($allocationChart['labels']),
                        datasets: [{
                            data: @json(array_map('floatval', $allocationChart['values'])),
                            backgroundColor: @json($chartColors),
                            borderColor: '#18181b',
                            borderWidth: 2,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        const percentages = @json($allocationChart['percentages']);
                                        return context.label + ': ' + percentages[context.dataIndex] + '%';
                                    }
                                }
                            }
                        }
                    }
                });
            })();
        </script>
    @else
        <p class="text-sm text-invest-muted text-center py-8">Belum ada posisi saham aktif.</p>
    @endif
</div>