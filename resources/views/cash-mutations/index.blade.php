<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Kas
        </h2>
    </x-slot>

    <div class="py-12">
        <div
            class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8"
            x-data="{
                tab: '{{ old('tipe') === 'WITHDRAW' ? 'withdraw' : (old('aksi') ? 'transaksi' : 'deposit') }}',
                historyTab: 'kas'
            }"
        >
            @if (session('status'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded-md">
                    {{ session('status') }}
                </div>
            @endif

            @include('cash-mutations.partials._summary-cards')

            <!-- Tab Aksi -->
            <div class="flex gap-2 mb-4">
                <button @click="tab = 'deposit'"
                    :class="tab === 'deposit' ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted'"
                    class="flex-1 px-4 py-2 rounded-full text-sm font-medium transition">
                    ↓ Deposit
                </button>
                <button @click="tab = 'withdraw'"
                    :class="tab === 'withdraw' ? 'bg-invest-red text-invest-text' : 'bg-invest-surface-2 text-invest-muted'"
                    class="flex-1 px-4 py-2 rounded-full text-sm font-medium transition">
                    ↑ Withdraw
                </button>
                <button @click="tab = 'transaksi'"
                    :class="tab === 'transaksi' ? 'bg-invest-blue text-invest-text' : 'bg-invest-surface-2 text-invest-muted'"
                    class="flex-1 px-4 py-2 rounded-full text-sm font-medium transition">
                    ⇄ Transaksi
                </button>
            </div>

            <div class="bg-invest-surface border border-invest-border rounded-lg shadow-sm p-6 mb-8">
                <div x-show="tab === 'deposit'">
                    @include('cash-mutations.partials._deposit-form')
                </div>
                <div x-show="tab === 'withdraw'" style="display: none;">
                    @include('cash-mutations.partials._withdraw-form')
                </div>
                <div x-show="tab === 'transaksi'" style="display: none;">
                    @include('transactions.partials._quick-form')
                </div>
            </div>

            <!-- Riwayat -->
            <div class="flex gap-2 mb-4">
                <button @click="historyTab = 'kas'"
                    :class="historyTab === 'kas' ? 'bg-invest-surface-2 text-invest-text' : 'text-invest-muted'"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition">
                    Kas
                </button>
                <button @click="historyTab = 'transaksi'"
                    :class="historyTab === 'transaksi' ? 'bg-invest-surface-2 text-invest-text' : 'text-invest-muted'"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition">
                    Transaksi
                </button>
            </div>

            <div x-show="historyTab === 'kas'">
                <div class="bg-invest-surface border border-invest-border rounded-lg shadow-sm p-6">
                    @include('cash-mutations.partials._table')
                </div>
            </div>
            <div x-show="historyTab === 'transaksi'" style="display: none;">
                <div class="bg-invest-surface border border-invest-border rounded-lg shadow-sm p-6">
                    @include('transactions.partials._table')
                </div>
            </div>

        </div>
    </div>
</x-app-layout>