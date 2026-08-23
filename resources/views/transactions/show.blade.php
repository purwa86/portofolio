<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Detail Transaksi — {{ $transaction->stock->ticker }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-invest-surface border border-invest-border overflow-hidden shadow-sm sm:rounded-lg p-6">

                <div class="mb-6 pb-6 border-b border-invest-border">
                    <p class="text-sm text-invest-muted">{{ $transaction->tanggal->format('d F Y') }}</p>
                    <h3 class="text-xl font-bold text-invest-text">
                        {{ $transaction->stock->ticker }} — {{ $transaction->stock->nama }}
                    </h3>
                    <span class="{{ $transaction->aksi->value === 'BUY' ? 'text-invest-green' : 'text-invest-red' }} font-semibold text-sm">
                        {{ $transaction->aksi->label() }}
                    </span>
                </div>

                @if ($transaction->aksi->value === 'BUY')
                    @include('transactions.partials._detail-buy')
                @else
                    @include('transactions.partials._detail-sell')
                @endif

                @if ($transaction->keterangan)
                    <div class="mt-6 pt-6 border-t border-invest-border">
                        <p class="text-sm text-invest-muted">Keterangan</p>
                        <p class="text-invest-text">{{ $transaction->keterangan }}</p>
                    </div>
                @endif

                <div class="mt-6 pt-6 border-t border-invest-border flex gap-4">
                    <a href="{{ route('transactions.edit', $transaction) }}" class="text-invest-blue hover:underline text-sm">
                        Edit Transaksi
                    </a>
                    <a href="{{ route('transactions.index') }}" class="text-invest-muted hover:text-invest-text hover:underline text-sm">
                        Kembali ke Daftar
                    </a>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
