<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Detail Transaksi — {{ $transaction->stock->ticker }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                <div class="mb-6 pb-6 border-b border-gray-200">
                    <p class="text-sm text-gray-500">{{ $transaction->tanggal->format('d F Y') }}</p>
                    <h3 class="text-xl font-bold text-gray-900">
                        {{ $transaction->stock->ticker }} — {{ $transaction->stock->nama }}
                    </h3>
                    <span class="{{ $transaction->aksi->value === 'BUY' ? 'text-green-700' : 'text-red-700' }} font-semibold text-sm">
                        {{ $transaction->aksi->label() }}
                    </span>
                </div>

                @if ($transaction->aksi->value === 'BUY')
                    @include('transactions.partials._detail-buy')
                @else
                    @include('transactions.partials._detail-sell')
                @endif

                @if ($transaction->keterangan)
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <p class="text-sm text-gray-500">Keterangan</p>
                        <p class="text-gray-700">{{ $transaction->keterangan }}</p>
                    </div>
                @endif

                <div class="mt-6 pt-6 border-t border-gray-200 flex gap-4">
                    <a href="{{ route('transactions.edit', $transaction) }}" class="text-indigo-600 hover:underline text-sm">
                        Edit Transaksi
                    </a>
                    <a href="{{ route('transactions.index') }}" class="text-gray-600 hover:underline text-sm">
                        Kembali ke Daftar
                    </a>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>