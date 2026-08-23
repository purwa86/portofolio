<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Performa
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex gap-2 mb-6">
                <a href="{{ route('performa.index', ['tab' => 'portfolio']) }}"
                   class="px-4 py-2 rounded-full text-sm {{ $tab === 'portfolio' ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
                    Portfolio
                </a>
                <a href="{{ route('performa.index', ['tab' => 'trade']) }}"
                   class="px-4 py-2 rounded-full text-sm {{ $tab === 'trade' ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
                    Trade
                </a>
                <a href="{{ route('performa.index', ['tab' => 'modal']) }}"
                   class="px-4 py-2 rounded-full text-sm {{ $tab === 'modal' ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
                    Modal
                </a>
            </div>

            @if ($tab === 'portfolio')
                @include('performa.partials._tab-portfolio')
            @elseif ($tab === 'trade')
                @include('performa.partials._tab-trade')
            @elseif ($tab === 'modal')
                @include('performa.partials._tab-modal')
            @endif

        </div>
    </div>
</x-app-layout>