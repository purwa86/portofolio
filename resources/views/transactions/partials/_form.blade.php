{{--
    Sub view form BUY/SELL, dipakai bersama oleh create.blade.php dan
    edit.blade.php (DRY — materi-view-spasi.md: "Biasakan Memakai Sub View").
    Variabel $transaction bersifat optional; null berarti mode create.
--}}

@php
    $isEdit = isset($transaction);
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('transactions.update', $transaction) : route('transactions.store') }}"
    class="space-y-6"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="stock_id" value="Saham / Aset" />
        <select
            id="stock_id"
            name="stock_id"
            class="mt-1 block w-full bg-invest-surface-2 border-invest-border text-invest-text rounded-md shadow-sm focus:border-invest-green focus:ring-invest-green"
            required
        >
            <option value="">-- Pilih --</option>
            @foreach ($stocks as $stock)
                <option
                    value="{{ $stock->id }}"
                    @selected(old('stock_id', $isEdit ? $transaction->stock_id : null) == $stock->id)
                >
                    {{ $stock->ticker }} — {{ $stock->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('stock_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label value="Aksi" />
        <div class="mt-2 flex gap-4">
            <label class="inline-flex items-center">
                <input
                    type="radio"
                    name="aksi"
                    value="BUY"
                    class="bg-invest-surface-2 border-invest-border text-invest-green focus:ring-invest-green focus:ring-offset-invest-bg"
                    @checked(old('aksi', $isEdit ? $transaction->aksi->value : 'BUY') === 'BUY')
                >
                <span class="ml-2 text-invest-green font-medium">BUY</span>
            </label>
            <label class="inline-flex items-center">
                <input
                    type="radio"
                    name="aksi"
                    value="SELL"
                    class="bg-invest-surface-2 border-invest-border text-invest-red focus:ring-invest-red focus:ring-offset-invest-bg"
                    @checked(old('aksi', $isEdit ? $transaction->aksi->value : null) === 'SELL')
                >
                <span class="ml-2 text-invest-red font-medium">SELL</span>
            </label>
        </div>
        <x-input-error :messages="$errors->get('aksi')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="tanggal" value="Tanggal" />
        <x-text-input
            id="tanggal"
            name="tanggal"
            type="date"
            class="mt-1 block w-full"
            :value="old('tanggal', $isEdit ? $transaction->tanggal->format('Y-m-d') : now()->format('Y-m-d'))"
            required
        />
        <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <x-input-label for="lot" value="Lot" />
            <x-text-input
                id="lot"
                name="lot"
                type="number"
                step="0.0001"
                class="mt-1 block w-full"
                :value="old('lot', $isEdit ? $transaction->lot : '')"
                required
            />
            <x-input-error :messages="$errors->get('lot')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="harga" value="Harga per Lembar/Unit" />
            <x-text-input
                id="harga"
                name="harga"
                type="text"
                inputmode="decimal"
                class="mt-1 block w-full"
                :value="old('harga', $isEdit ? $transaction->harga : '')"
                required
            />
            <x-input-error :messages="$errors->get('harga')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="fee" value="Fee (opsional)" />
        <x-text-input
            id="fee"
            name="fee"
            type="text"
            inputmode="decimal"
            class="mt-1 block w-full"
            :value="old('fee', $isEdit ? $transaction->fee : '0')"
        />
        <x-input-error :messages="$errors->get('fee')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="keterangan" value="Keterangan (opsional)" />
        <textarea
            id="keterangan"
            name="keterangan"
            rows="3"
            class="mt-1 block w-full bg-invest-surface-2 border-invest-border text-invest-text placeholder-invest-muted rounded-md shadow-sm focus:border-invest-green focus:ring-invest-green"
        >{{ old('keterangan', $isEdit ? $transaction->keterangan : '') }}</textarea>
        <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>
            {{ $isEdit ? 'Perbarui Transaksi' : 'Simpan Transaksi' }}
        </x-primary-button>

        <a href="{{ route('transactions.index') }}" class="text-sm text-invest-muted hover:text-invest-text underline">
            Batal
        </a>
    </div>
</form>
