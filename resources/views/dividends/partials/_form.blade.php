{{-- Sub view form dividen, dipakai bersama create & edit (DRY).
     Auto-isi Lot dari posisi portofolio saat ini (PRD Bab 7.3). --}}

@php
    $isEdit = isset($dividend);
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('dividends.update', $dividend) : route('dividends.store') }}"
    class="space-y-6"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="stock_id" value="Ticker" />
        <select
            id="stock_id"
            name="stock_id"
            onchange="prefillLotFromPortfolio(this)"
            class="mt-1 block w-full bg-invest-surface-2 border-invest-border text-invest-text rounded-md shadow-sm focus:border-invest-green focus:ring-invest-green"
            required
        >
            <option value="">-- Pilih Saham --</option>
            @foreach ($stocks as $stock)
                <option
                    value="{{ $stock->id }}"
                    data-lot="{{ $stock->portfolio?->lot ?? '0' }}"
                    @selected(old('stock_id', $isEdit ? $dividend->stock_id : null) == $stock->id)
                >
                    {{ $stock->ticker }} — {{ $stock->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('stock_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="tanggal" value="Tanggal" />
        <x-text-input
            id="tanggal"
            name="tanggal"
            type="date"
            class="mt-1 block w-full"
            :value="old('tanggal', $isEdit ? $dividend->tanggal->format('Y-m-d') : now()->format('Y-m-d'))"
            required
        />
        <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <x-input-label for="dps" value="DPS (Rp per lembar)" />
            <x-text-input
                id="dps"
                name="dps"
                type="text"
                inputmode="decimal"
                class="mt-1 block w-full"
                :value="old('dps', $isEdit ? $dividend->dps : '')"
                required
            />
            <x-input-error :messages="$errors->get('dps')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="lot" value="Lot Dimiliki" />
            <x-text-input
                id="lot"
                name="lot"
                type="number"
                step="0.0001"
                class="mt-1 block w-full"
                :value="old('lot', $isEdit ? $dividend->lot : '')"
                required
            />
            <p class="mt-1 text-xs text-invest-muted">Otomatis terisi dari portofolio saat ini, bisa diubah manual.</p>
            <x-input-error :messages="$errors->get('lot')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="keterangan" value="Keterangan (opsional)" />
        <textarea
            id="keterangan"
            name="keterangan"
            rows="3"
            class="mt-1 block w-full bg-invest-surface-2 border-invest-border text-invest-text rounded-md shadow-sm focus:border-invest-green focus:ring-invest-green"
        >{{ old('keterangan', $isEdit ? $dividend->keterangan : '') }}</textarea>
        <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>
            {{ $isEdit ? 'Perbarui Dividen' : 'Simpan Dividen' }}
        </x-primary-button>

        <a href="{{ route('dividends.index') }}" class="text-sm text-invest-muted underline">
            Batal
        </a>
    </div>
</form>

<script>
    function prefillLotFromPortfolio(select) {
        const lotInput = document.getElementById('lot');
        const selectedOption = select.options[select.selectedIndex];
        const lot = selectedOption?.dataset?.lot;

        if (lot && lotInput && !lotInput.value) {
            lotInput.value = parseFloat(lot);
        }
    }
</script>