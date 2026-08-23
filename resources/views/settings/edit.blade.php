<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Pengaturan
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-invest-surface border border-invest-border overflow-hidden shadow-sm sm:rounded-lg p-6">

                @if (session('status'))
                    <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded-md">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="tanggal_deposit_pertama" value="Tanggal Mulai Investasi" />
                        <x-text-input
                            id="tanggal_deposit_pertama"
                            name="tanggal_deposit_pertama"
                            type="date"
                            class="mt-1 block w-full"
                            :value="old('tanggal_deposit_pertama', $currentValue)"
                        />
                        <p class="mt-1 text-xs text-invest-muted">
                            Dipakai untuk menghitung Annualized ROE (CAGR). Kosongkan untuk
                            memakai deteksi otomatis dari deposit manual pertama.
                        </p>
                        <x-input-error :messages="$errors->get('tanggal_deposit_pertama')" class="mt-2" />
                    </div>

                    <x-primary-button>Simpan Pengaturan</x-primary-button>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>