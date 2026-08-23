<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Tambah Saham / Aset Baru
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-invest-surface border border-invest-border overflow-hidden shadow-sm sm:rounded-lg p-6">

                <form method="POST" action="{{ route('stocks.store') }}" class="space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="ticker" value="Ticker" />
                        <x-text-input
                            id="ticker"
                            name="ticker"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('ticker')"
                            required
                            autofocus
                        />
                        <x-input-error :messages="$errors->get('ticker')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="nama" value="Nama" />
                        <x-text-input
                            id="nama"
                            name="nama"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('nama')"
                            required
                        />
                        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="kategori" value="Kategori" />
                        <select
                            id="kategori"
                            name="kategori"
                            class="mt-1 block w-full bg-invest-surface-2 border-invest-border text-invest-text rounded-md shadow-sm focus:border-invest-green focus:ring-invest-green"
                            required
                        >
                            <option value="SAHAM" @selected(old('kategori', 'SAHAM') === 'SAHAM')>Saham</option>
                            <option value="LOGAM_MULIA" @selected(old('kategori') === 'LOGAM_MULIA')>Logam Mulia</option>
                            <option value="CRYPTO" @selected(old('kategori') === 'CRYPTO')>Aset Crypto</option>
                        </select>
                        <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="sektor" value="Sektor (opsional, khusus Saham)" />
                        <x-text-input
                            id="sektor"
                            name="sektor"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('sektor')"
                        />
                        <x-input-error :messages="$errors->get('sektor')" class="mt-2" />
                    </div>

                    <div class="flex items-center gap-4">
                        <x-primary-button>Simpan</x-primary-button>
                        <a href="{{ route('stocks.index') }}" class="text-sm text-invest-muted hover:text-invest-text underline">
                            Batal
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
