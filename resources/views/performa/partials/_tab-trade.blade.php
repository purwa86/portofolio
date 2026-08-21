{{-- Sub view Tab Trade (PRD Bab 7.2) --}}

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <div class="bg-invest-surface border border-invest-border rounded-lg p-6 text-center">
        <p class="text-4xl font-bold text-invest-green">{{ number_format($tradeStats['win_rate'], 2) }}%</p>
        <p class="text-sm text-invest-muted mt-1">Win Rate</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-6 text-center">
        <p class="text-4xl font-bold text-invest-text">
            {{ $tradeStats['profit_factor'] === null ? '∞' : number_format($tradeStats['profit_factor'], 2) }}
        </p>
        <p class="text-sm text-invest-muted mt-1">Profit Factor</p>
    </div>
</div>

<div class="bg-invest-surface border border-invest-border rounded-lg p-6 mb-6">
    <div class="flex justify-around text-center">
        <div>
            <p class="text-2xl font-bold text-invest-text">{{ $tradeStats['total_order'] }}</p>
            <p class="text-xs text-invest-muted">Trades</p>
        </div>
        <div>
            <p class="text-2xl font-bold text-invest-green">{{ $tradeStats['wins'] }}</p>
            <p class="text-xs text-invest-muted">Wins</p>
        </div>
        <div>
            <p class="text-2xl font-bold text-invest-red">{{ $tradeStats['losses'] }}</p>
            <p class="text-xs text-invest-muted">Loss</p>
        </div>
    </div>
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