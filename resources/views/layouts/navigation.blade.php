<nav class="bg-invest-surface border-b border-invest-border sticky top-0 z-40">
    {{-- Baris atas: logo + akun --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-14">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                <x-application-logo class="block h-7 w-auto fill-current text-invest-green" />
                <span class="font-semibold text-invest-text hidden sm:inline">InvestTrack</span>
            </a>

            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button class="w-9 h-9 rounded-full bg-invest-surface-2 border border-invest-border flex items-center justify-center text-invest-text text-sm font-semibold hover:border-invest-green transition">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </button>
                </x-slot>

                <x-slot name="content">
                    <div class="px-4 py-2 border-b border-invest-border">
                        <div class="text-sm font-medium text-invest-text">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-invest-muted">{{ Auth::user()->email }}</div>
                    </div>

                    <x-dropdown-link :href="route('settings.edit')">
                        ⚙️ Pengaturan
                    </x-dropdown-link>

                    <x-dropdown-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-dropdown-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault();
                                            this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>

    {{-- Baris bawah: navigasi ikon, horizontal-scroll di layar sempit --}}
    <div class="max-w-7xl mx-auto px-2 sm:px-6 lg:px-8">
        @php
            $navItems = [
                ['route' => 'dashboard', 'active' => 'dashboard', 'icon' => '🏠', 'label' => 'Dashboard'],
                //['route' => 'transactions.index', 'active' => 'transactions.*', 'icon' => '🔄', 'label' => 'Transaksi'],
                ['route' => 'cash-mutations.index', 'active' => 'cash-mutations.*', 'icon' => '💰', 'label' => 'Transaksi'],
                ['route' => 'dividends.index', 'active' => 'dividends.*', 'icon' => '💵', 'label' => 'Dividen'],
                //['route' => 'performa.index', 'active' => 'performa.*', 'icon' => '📈', 'label' => 'Performa'],
                ['route' => 'goals.index', 'active' => 'goals.*', 'icon' => '🎯', 'label' => 'Target'],
                //['route' => 'stocks.index', 'active' => 'stocks.*', 'icon' => '📄', 'label' => 'Saham'],
            ];
        @endphp

        <div class="flex gap-1 overflow-x-auto no-scrollbar">
            @foreach ($navItems as $item)
                <a href="{{ route($item['route']) }}"
                   class="flex flex-col items-center justify-center shrink-0 px-4 py-2 min-w-[68px] border-b-2 transition
                          {{ request()->routeIs($item['active'])
                                ? 'border-invest-green text-invest-green'
                                : 'border-transparent text-invest-muted hover:text-invest-text' }}">
                    <span class="text-lg leading-none">{{ $item['icon'] }}</span>
                    <span class="text-[11px] mt-1 font-medium whitespace-nowrap">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</nav>