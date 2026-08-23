<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-invest-text leading-tight">
                Daftar Saham
            </h2>

            <a href="{{ route('stocks.create') }}"
                class="inline-flex items-center px-4 py-2 bg-invest-green text-invest-bg text-sm font-medium rounded-md hover:bg-invest-green-dim"
            >
                + Saham Baru
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            
            <div class="bg-invest-surface border border-invest-border overflow-hidden shadow-sm sm:rounded-lg p-6">
                @include('stocks.partials._table')
            </div>
        </div>
    </div>
</x-app-layout>
