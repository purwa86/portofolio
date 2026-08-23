{{-- Sub view: form inline Edit Harga per ticker (dipisah dari _table
     agar tabel tetap ringkas — materi-view-spasi.md: "Memecah File") --}}

<form method="POST" action="{{ route('stocks.update-price', $stock) }}" class="flex items-end gap-4">
    @csrf
    @method('PATCH')

    <div>
        <x-input-label :for="'harga-'.$stock->id" value="Harga Baru" />
        <x-text-input
            :id="'harga-'.$stock->id"
            name="harga"
            type="text"
            inputmode="decimal"
            class="mt-1 block w-40"
            :value="old('harga', $stock->stockPrice?->harga)"
            required
        />
        <x-input-error :messages="$errors->get('harga')" class="mt-1" />
    </div>

    <div class="flex items-center pb-2">
        <label class="inline-flex items-center">
            <input
                type="checkbox"
                name="is_locked_manual"
                value="1"
                class="rounded bg-invest-surface-2 border-invest-border text-invest-green focus:ring-invest-green focus:ring-offset-invest-bg"
                @checked(old('is_locked_manual', $stock->stockPrice?->is_locked_manual))
            >
            <span class="ml-2 text-sm text-invest-muted">Kunci dari update otomatis</span>
        </label>
    </div>

    <x-primary-button>Simpan Harga</x-primary-button>
</form>
