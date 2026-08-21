{{-- Sub view Tab Modal: breakdown komposisi equity (PRD Bab 7.2) --}}

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-invest-surface border border-invest-border rounded-lg p-4 text-center">
        <p class="text-sm text-invest-muted">Simple ROE</p>
        <p class="text-xl font-bold {{ $modalBreakdown['roe_simple'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $modalBreakdown['roe_simple'] >= 0 ? '+' : '' }}{{ number_format($modalBreakdown['roe_simple'], 2) }}%
        </p>
    </div>
    <div class="bg-invest-surface border-2 border-invest-green rounded-lg p-4 text-center">
        <p class="text-sm text-invest-muted">Total Return ROE</p>
        <p class="text-xl font-bold {{ $modalBreakdown['roe_total_return'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $modalBreakdown['roe_total_return'] >= 0 ? '+' : '' }}{{ number_format($modalBreakdown['roe_total_return'], 2) }}%
        </p>
    </div>
    <div class="bg-invest-surface border border-invest-border rounded-lg p-4 text-center">
        <p class="text-sm text-invest-muted">Annualized (CAGR)</p>
        <p class="text-xl font-bold {{ $modalBreakdown['roe_annualized'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $modalBreakdown['roe_annualized'] >= 0 ? '+' : '' }}{{ number_format($modalBreakdown['roe_annualized'], 2) }}%
        </p>
    </div>
</div>

<div class="bg-invest-surface border border-invest-border rounded-lg p-6">
    <h3 class="text-lg font-semibold text-invest-text mb-4">Breakdown Komposisi Equity</h3>
    <div class="divide-y divide-invest-border">
        <div class="py-3 flex justify-between">
            <span class="text-invest-muted">Modal Disetor</span>
            <span class="font-semibold text-invest-text">Rp{{ number_format($modalBreakdown['modal_disetor'], 0, ',', '.') }}</span>
        </div>
        <div class="py-3 flex justify-between">
            <span class="text-invest-muted">Unrealized P&L</span>
            <span class="font-semibold {{ $modalBreakdown['unrealized_pnl'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
                {{ $modalBreakdown['unrealized_pnl'] >= 0 ? '+' : '' }}Rp{{ number_format($modalBreakdown['unrealized_pnl'], 0, ',', '.') }}
            </span>
        </div>
        <div class="py-3 flex justify-between">
            <span class="text-invest-muted">Realized P&L</span>
            <span class="font-semibold {{ $modalBreakdown['realized_pnl'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
                {{ $modalBreakdown['realized_pnl'] >= 0 ? '+' : '' }}Rp{{ number_format($modalBreakdown['realized_pnl'], 0, ',', '.') }}
            </span>
        </div>
        <div class="py-3 flex justify-between">
            <span class="text-invest-muted">Total Dividen</span>
            <span class="font-semibold text-invest-amber">+Rp{{ number_format($modalBreakdown['total_dividend'], 0, ',', '.') }}</span>
        </div>
        <div class="py-3 flex justify-between">
            <span class="text-invest-muted">Saldo Kas</span>
            <span class="font-semibold text-invest-text">Rp{{ number_format($modalBreakdown['saldo_kas'], 0, ',', '.') }}</span>
        </div>
        <div class="py-3 flex justify-between border-t-2 border-invest-border pt-4">
            <span class="text-invest-text font-bold">Total Equity</span>
            <span class="font-bold text-invest-text">Rp{{ number_format($modalBreakdown['total_equity'], 0, ',', '.') }}</span>
        </div>
    </div>
</div>