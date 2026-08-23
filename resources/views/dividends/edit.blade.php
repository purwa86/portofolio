<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Edit Dividen — {{ $dividend->stock->ticker }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-invest-surface border border-invest-border overflow-hidden shadow-sm sm:rounded-lg p-6">
                @include('dividends.partials._form')
            </div>
        </div>
    </div>
</x-app-layout>