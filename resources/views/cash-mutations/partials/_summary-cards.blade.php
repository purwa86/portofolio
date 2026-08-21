<div class="grid grid-cols-2 gap-4 mb-6">
    <div class="bg-invest-surface rounded-lg border border-invest-border p-4">
        <p class="text-sm text-invest-muted">Total Deposit</p>
        <p class="text-2xl font-bold text-invest-blue">Rp{{ number_format($breakdown['deposit_total'], 0, ',', '.') }}</p>
        <p class="text-xs text-invest-muted mt-1">{{ $breakdown['deposit_count'] }}x setor</p>
    </div>
    <div class="bg-invest-surface rounded-lg border border-invest-border p-4">
        <p class="text-sm text-invest-muted">Total Withdraw</p>
        <p class="text-2xl font-bold text-invest-red">Rp{{ number_format($breakdown['withdraw_total'], 0, ',', '.') }}</p>
        <p class="text-xs text-invest-muted mt-1">{{ $breakdown['withdraw_count'] }}x tarik</p>
    </div>
    <div class="bg-invest-surface rounded-lg border border-invest-border p-4">
        <p class="text-sm text-invest-muted">Modal Bersih</p>
        <p class="text-2xl font-bold text-invest-text">Rp{{ number_format($modalBersih, 0, ',', '.') }}</p>
        <p class="text-xs text-invest-muted mt-1">Deposit − Withdraw</p>
    </div>
    <div class="bg-invest-surface rounded-lg border border-invest-border p-4">
        <p class="text-sm text-invest-muted">Saldo Kas</p>
        <p class="text-2xl font-bold text-invest-green">Rp{{ number_format($saldoKas, 0, ',', '.') }}</p>
        <p class="text-xs text-invest-muted mt-1">Siap diinvestasikan</p>
    </div>
</div>