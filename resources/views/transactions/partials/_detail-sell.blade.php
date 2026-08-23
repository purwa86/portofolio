@php
    $isProfit = bccomp($sellDetail['realized_gain'], '0', 2) >= 0;
@endphp

<div class="grid grid-cols-2 gap-6">
    <div>
        <p class="text-sm text-invest-muted">Avg Buy Price (FIFO)</p>
        <p class="text-lg font-semibold text-invest-text">
            Rp{{ number_format($sellDetail['avg_price_before'], 0, ',', '.') }} / lembar
        </p>
    </div>

    <div>
        <p class="text-sm text-invest-muted">Harga Jual</p>
        <p class="text-lg font-semibold text-invest-text">
            Rp{{ number_format($transaction->harga, 0, ',', '.') }} / lembar
        </p>
    </div>

    <div>
        <p class="text-sm text-invest-muted">Lot Terjual</p>
        <p class="text-lg font-semibold text-invest-text">
            {{ number_format($transaction->lot, 4, ',', '.') }} lot
        </p>
    </div>

    <div>
        <p class="text-sm text-invest-muted">Fee</p>
        <p class="text-lg font-semibold text-invest-text">
            Rp{{ number_format($transaction->fee, 0, ',', '.') }}
        </p>
    </div>

    <div class="col-span-2 pt-4 border-t border-invest-border">
        <p class="text-sm text-invest-muted">Net Amount (masuk ke Kas)</p>
        <p class="text-lg font-semibold text-invest-text">
            Rp{{ number_format($transaction->total_termasuk_fee, 0, ',', '.') }}
        </p>
    </div>
</div>

<div class="mt-6 p-4 rounded-lg border {{ $isProfit ? 'bg-invest-green/10 border-invest-green/30' : 'bg-invest-red/10 border-invest-red/30' }}">
    <p class="text-sm {{ $isProfit ? 'text-invest-green' : 'text-invest-red' }}">
        Realized {{ $isProfit ? 'Gain' : 'Loss' }}
    </p>
    <p class="text-2xl font-bold {{ $isProfit ? 'text-invest-green' : 'text-invest-red' }}">
        {{ $isProfit ? '+' : '' }}Rp{{ number_format($sellDetail['realized_gain'], 0, ',', '.') }}
    </p>
</div>
