{{-- Sub view: 6 summary card (PRD Bab 7.1) --}}

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Total Equity</p>
        <p class="text-2xl font-bold text-invest-text">Rp{{ number_format($summary['total_equity'], 0, ',', '.') }}</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Modal Bersih</p>
        <p class="text-2xl font-bold text-invest-text">Rp{{ number_format($summary['modal_bersih'], 0, ',', '.') }}</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Unrealized P&L</p>
        <p class="text-2xl font-bold {{ $summary['unrealized_pnl'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $summary['unrealized_pnl'] >= 0 ? '+' : '' }}Rp{{ number_format($summary['unrealized_pnl'], 0, ',', '.') }}
        </p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">P&L %</p>
        <p class="text-2xl font-bold {{ $summary['pnl_percentage'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $summary['pnl_percentage'] >= 0 ? '+' : '' }}{{ number_format($summary['pnl_percentage'], 2) }}%
        </p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Total Invested</p>
        <p class="text-2xl font-bold text-invest-text">Rp{{ number_format($summary['total_invested'], 0, ',', '.') }}</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Saldo Kas</p>
        <p class="text-2xl font-bold text-invest-green">Rp{{ number_format($summary['saldo_kas'], 0, ',', '.') }}</p>
    </div>
</div>
