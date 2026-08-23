{{-- Sub view: kartu detail untuk transaksi BUY (PRD Bab 7.4) --}}

<div class="grid grid-cols-2 gap-6">
    <div>
        <p class="text-sm text-invest-muted">Harga Beli</p>
        <p class="text-lg font-semibold text-invest-text">
            Rp{{ number_format($transaction->harga, 0, ',', '.') }} / lembar
        </p>
    </div>

    <div>
        <p class="text-sm text-invest-muted">Lot</p>
        <p class="text-lg font-semibold text-invest-text">
            {{ number_format($transaction->lot, 4, ',', '.') }} lot
        </p>
    </div>

    <div>
        <p class="text-sm text-invest-muted">Amount</p>
        <p class="text-lg font-semibold text-invest-text">
            Rp{{ number_format($transaction->total_termasuk_fee - $transaction->fee, 0, ',', '.') }}
        </p>
    </div>

    <div>
        <p class="text-sm text-invest-muted">Fee</p>
        <p class="text-lg font-semibold text-invest-text">
            Rp{{ number_format($transaction->fee, 0, ',', '.') }}
        </p>
    </div>

    <div class="col-span-2 pt-4 border-t border-invest-border">
        <p class="text-sm text-invest-muted">Total Bayar</p>
        <p class="text-2xl font-bold text-invest-green">
            Rp{{ number_format($transaction->total_termasuk_fee, 0, ',', '.') }}
        </p>
    </div>
</div>
