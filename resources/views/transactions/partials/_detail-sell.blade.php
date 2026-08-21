@php
    $isProfit = bccomp($sellDetail['realized_gain'], '0', 2) >= 0;
@endphp

<div class="grid grid-cols-2 gap-6">
    <div>
        <p class="text-sm text-gray-500">Avg Buy Price (FIFO)</p>
        <p class="text-lg font-semibold text-gray-900">
            Rp{{ number_format($sellDetail['avg_price_before'], 0, ',', '.') }} / lembar
        </p>
    </div>

    <div>
        <p class="text-sm text-gray-500">Harga Jual</p>
        <p class="text-lg font-semibold text-gray-900">
            Rp{{ number_format($transaction->harga, 0, ',', '.') }} / lembar
        </p>
    </div>

    <div>
        <p class="text-sm text-gray-500">Lot Terjual</p>
        <p class="text-lg font-semibold text-gray-900">
            {{ number_format($transaction->lot, 4, ',', '.') }} lot
        </p>
    </div>

    <div>
        <p class="text-sm text-gray-500">Fee</p>
        <p class="text-lg font-semibold text-gray-900">
            Rp{{ number_format($transaction->fee, 0, ',', '.') }}
        </p>
    </div>

    <div class="col-span-2 pt-4 border-t border-gray-200">
        <p class="text-sm text-gray-500">Net Amount (masuk ke Kas)</p>
        <p class="text-lg font-semibold text-gray-900">
            Rp{{ number_format($transaction->total_termasuk_fee, 0, ',', '.') }}
        </p>
    </div>
</div>

<div class="mt-6 p-4 rounded-lg {{ $isProfit ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' }}">
    <p class="text-sm {{ $isProfit ? 'text-green-700' : 'text-red-700' }}">
        Realized {{ $isProfit ? 'Gain' : 'Loss' }}
    </p>
    <p class="text-2xl font-bold {{ $isProfit ? 'text-green-700' : 'text-red-700' }}">
        {{ $isProfit ? '+' : '' }}Rp{{ number_format($sellDetail['realized_gain'], 0, ',', '.') }}
    </p>
</div>