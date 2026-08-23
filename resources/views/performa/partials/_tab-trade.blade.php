{{-- Sub view Tab Trade (PRD Bab 7.2), termasuk gauge visual Win Rate
     sesuai referensi visual user. --}}

<div class="bg-invest-surface border border-invest-border rounded-lg p-6 mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-center">

        <div class="space-y-6">
            <div>
                <p class="text-4xl font-bold text-invest-green">{{ number_format($tradeStats['win_rate'], 2) }}%</p>
                <p class="text-sm text-invest-muted mt-1">Win Rate</p>
            </div>
            <div>
                <p class="text-3xl font-bold text-invest-text">
                    {{ $tradeStats['profit_factor'] === null ? '∞' : number_format($tradeStats['profit_factor'], 2) }}
                </p>
                <p class="text-sm text-invest-muted mt-1">Profit Factor</p>
            </div>
        </div>

        <div class="flex flex-col items-center">
            <div style="height: 160px; width: 160px; position: relative;">
                <canvas id="winRateGauge"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-2xl font-bold text-invest-text">{{ $tradeStats['total_order'] }}</span>
                    <span class="text-xs text-invest-muted">Trades</span>
                </div>
            </div>
            
            <div class="flex gap-6 mt-3">
                <div class="text-center">
                    <p class="text-lg font-bold text-invest-green">{{ $tradeStats['wins'] }}</p>
                    <p class="text-xs text-invest-muted">Wins</p>
                </div>
                <div class="text-center">
                    <p class="text-lg font-bold text-invest-red">{{ $tradeStats['losses'] }}</p>
                    <p class="text-xs text-invest-muted">Loss</p>
                </div>
            </div>
        </div>

    </div>

    @if ($tradeStats['total_order'] > 0)
        <script>
            (function () {
                const ctx = document.getElementById('winRateGauge');
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        datasets: [{
                            data: [{{ $tradeStats['wins'] }}, {{ $tradeStats['losses'] }}],
                            backgroundColor: ['#22c55e', '#3f3f46'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        rotation: -90,
                        circumference: 180,
                        cutout: '75%',
                        plugins: {
                            legend: { display: false },
                            tooltip: { enabled: false },
                        },
                    },
                });
            })();
        </script>
    @endif
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Total Transaksi (SELL)</p>
        <p class="text-xl font-bold text-invest-text">Rp{{ number_format($tradeStats['total_transaksi'], 0, ',', '.') }}</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Total Order</p>
        <p class="text-xl font-bold text-invest-text">{{ $tradeStats['total_order'] }}</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Max Profit</p>
        <p class="text-xl font-bold text-invest-green">+Rp{{ number_format($tradeStats['max_profit'], 0, ',', '.') }}</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Max Loss</p>
        <p class="text-xl font-bold text-invest-red">Rp{{ number_format($tradeStats['max_loss'], 0, ',', '.') }}</p>
    </div>
</div>