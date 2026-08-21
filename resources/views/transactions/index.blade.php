<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-invest-text leading-tight">
                Riwayat Transaksi
            </h2>
            
               <a href="{{ route('transactions.create') }}"
                class="inline-flex items-center px-4 py-2 bg-invest-green text-invest-bg text-sm font-medium rounded-md hover:bg-invest-green-dim"
            >
                + Transaksi Baru
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded-md">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-invest-surface border border-invest-border overflow-hidden shadow-sm sm:rounded-lg p-6">
                @include('transactions.partials._table')
            </div>
        </div>
    </div>
</x-app-layout>