<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Dashboard
        </h2>
    </x-slot>

    @php
        // Palet warna dipusatkan di sini (bukan hardcode di tiap sub-view
        // chart) supaya konsisten jika ada grafik lain butuh palet sama.
        $chartColors = ['#22c55e', '#3b82f6', '#a855f7', '#f59e0b', '#ef4444', '#06b6d4', '#ec4899', '#84cc16', '#f97316', '#6366f1'];
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('partials.dashboard._summary-cards')
            @include('partials.dashboard._roe-cards')
            @include('partials.dashboard._allocation-chart')
            @include('partials.dashboard._holdings-list')
        </div>
    </div>
</x-app-layout>