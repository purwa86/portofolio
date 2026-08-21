<form method="POST" action="{{ route('cash-mutations.store') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="tipe" value="DEPOSIT">

    <div>
        <x-input-label for="dep_tanggal" value="Tanggal" />
        <x-text-input id="dep_tanggal" name="tanggal" type="date" class="mt-1 block w-full" :value="old('tanggal', now()->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="dep_jumlah" value="Jumlah (Rp)" />
        <x-text-input id="dep_jumlah" name="jumlah" type="text" inputmode="decimal" class="mt-1 block w-full" :value="old('jumlah')" required />
        <x-input-error :messages="$errors->get('jumlah')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="dep_keterangan" value="Keterangan (opsional)" />
        <x-text-input id="dep_keterangan" name="keterangan" type="text" class="mt-1 block w-full" :value="old('keterangan')" />
    </div>

    <x-primary-button class="w-full justify-center py-3">✓ Simpan Deposit</x-primary-button>
</form>