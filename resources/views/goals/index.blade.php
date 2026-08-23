<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-invest-text leading-tight">
                Target Keuangan
            </h2>
            
               <a href="{{ route('goals.create') }}"
                class="inline-flex items-center px-4 py-2 bg-invest-green text-invest-bg text-sm font-medium rounded-md hover:bg-invest-green-dim"
            >
                + Tambah Target Baru
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded-md">
                    {{ session('status') }}
                </div>
            @endif

            @forelse ($goals as $item)
                @include('goals.partials._card')
            @empty
                <div class="bg-invest-surface border border-invest-border rounded-lg p-8 text-center text-invest-muted">
                    Belum ada target keuangan. Klik "Tambah Target Baru" untuk memulai.
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>