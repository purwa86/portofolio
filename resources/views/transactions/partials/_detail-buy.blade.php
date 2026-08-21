{{-- Sub view: kartu detail untuk transaksi BUY (PRD Bab 7.4) --}}

<div class="grid grid-cols-2 gap-6">
    <div>
        <p class="text-sm text-gray-500">Harga Beli</p>
        <p class="text-lg font-semibold text-gray-900">
            Rp{{ number_format($transaction->harga, 0, ',', '.') }} / lembar
        </p>
    </div>

    <div>
        <p class="text-sm text-gray-500">Lot</p>
        <p class="text-lg font-semibold text-gray-900">
            {{ number_format($transaction->lot, 4, ',', '.') }} lot
        </p>
    </div>

    <div>
        <p class="text-sm text-gray-500">Amount</p>
        <p class="text-lg font-semibold text-gray-900">
            Rp{{ number_format($transaction->total_termasuk_fee - $transaction->fee, 0, ',', '.') }}
        </p>
    </div>

    <div>
        <p class="text-sm text-gray-500">Fee</p>
        <p class="text-lg font-semibold text-gray-900">
            Rp{{ number_format($transaction->fee, 0, ',', '.') }}
        </p>
    </div>

    <div class="col-span-2 pt-4 border-t border-gray-200">
        <p class="text-sm text-gray-500">Total Bayar</p>
        <p class="text-2xl font-bold text-green-700">
            Rp{{ number_format($transaction->total_termasuk_fee, 0, ',', '.') }}
        </p>
    </div>
</div>