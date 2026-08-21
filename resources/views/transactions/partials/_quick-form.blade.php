{{-- Sub view: form BUY/SELL ringkas untuk tab Transaksi di halaman Kas.
     Berbeda dari _form.blade.php (dipakai di halaman Transaksi mandiri)
     — versi ini pakai toggle button besar (bukan radio), sesuai
     referensi visual user. --}}

<div x-data="{ aksi: '{{ old('aksi', 'BUY') }}' }">
    <form method="POST" action="{{ route('transactions.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="return_to" value="kas">
        <input type="hidden" name="aksi" x-model="aksi">

        <div class="grid grid-cols-2 gap-3">
            <button type="button" @click="aksi = 'BUY'"
                :class="aksi === 'BUY' ? 'bg-invest-green text-invest-bg border-invest-green' : 'bg-transparent text-invest-green border-invest-green'"
                class="py-3 rounded-full font-bold border-2 transition">
                ↗ BUY
            </button>
            <button type="button" @click="aksi = 'SELL'"
                :class="aksi === 'SELL' ? 'bg-invest-red text-invest-text border-invest-red' : 'bg-transparent text-invest-red border-invest-red'"
                class="py-3 rounded-full font-bold border-2 transition">
                ↘ SELL
            </button>
        </div>

        <div class="flex justify-end">
            <a href="{{ route('stocks.create') }}" class="text-sm text-invest-blue hover:underline">+ Saham Baru</a>
        </div>

        <div>
            <x-input-label for="qf_tanggal" value="Tanggal" />
            <x-text-input id="qf_tanggal" name="tanggal" type="date" class="mt-1 block w-full" :value="old('tanggal', now()->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="qf_stock_id" value="Ticker" />
            <select id="qf_stock_id" name="stock_id" class="mt-1 block w-full bg-invest-surface-2 border-invest-border text-invest-text rounded-md shadow-sm focus:border-invest-green focus:ring-invest-green" required>
                <option value="">-- Pilih Saham --</option>
                @foreach ($stocks as $stock)
                    <option value="{{ $stock->id }}" @selected(old('stock_id') == $stock->id)>
                        {{ $stock->ticker }} — {{ $stock->nama }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('stock_id')" class="mt-2" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="qf_lot" value="Lot" />
                <x-text-input id="qf_lot" name="lot" type="number" step="0.0001" class="mt-1 block w-full" :value="old('lot', 1)" required />
                <x-input-error :messages="$errors->get('lot')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="qf_harga" value="Harga / Lembar" />
                <x-text-input id="qf_harga" name="harga" type="text" inputmode="decimal" class="mt-1 block w-full" :value="old('harga')" required />
                <x-input-error :messages="$errors->get('harga')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="qf_fee" value="Fee Broker" />
            <x-text-input id="qf_fee" name="fee" type="text" inputmode="decimal" class="mt-1 block w-full" :value="old('fee', 0)" />
        </div>

        <div>
            <x-input-label for="qf_keterangan" value="Keterangan (opsional)" />
            <x-text-input id="qf_keterangan" name="keterangan" type="text" class="mt-1 block w-full" :value="old('keterangan')" />
        </div>

        <button type="submit"
            :class="aksi === 'BUY' ? 'bg-invest-green text-invest-bg' : 'bg-invest-red text-invest-text'"
            class="w-full py-3 rounded-full font-semibold uppercase tracking-wide transition">
            <span x-text="'✓ Simpan ' + aksi"></span>
        </button>
    </form>
</div>