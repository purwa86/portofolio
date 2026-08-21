{{-- 
    Sub view form Deposit/Withdraw, dipakai bersama create & edit
    (DRY, pola sama dengan _form.blade.php Transaksi).
--}}

@php
    $isEdit = isset($mutation);
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('cash-mutations.update', $mutation) : route('cash-mutations.store') }}"
    class="space-y-6"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <x-input-label value="Tipe Mutasi" />
        <div class="mt-2 flex gap-4">
            <label class="inline-flex items-center">
                <input
                    type="radio"
                    name="tipe"
                    value="DEPOSIT"
                    class="text-green-600 focus:ring-green-500"
                    @checked(old('tipe', $isEdit ? $mutation->tipe->value : 'DEPOSIT') === 'DEPOSIT')
                >
                <span class="ml-2 text-green-700 font-medium">Setor (Deposit)</span>
            </label>
            <label class="inline-flex items-center">
                <input
                    type="radio"
                    name="tipe"
                    value="WITHDRAW"
                    class="text-red-600 focus:ring-red-500"
                    @checked(old('tipe', $isEdit ? $mutation->tipe->value : null) === 'WITHDRAW')
                >
                <span class="ml-2 text-red-700 font-medium">Tarik (Withdraw)</span>
            </label>
        </div>
        <x-input-error :messages="$errors->get('tipe')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="tanggal" value="Tanggal" />
        <x-text-input
            id="tanggal"
            name="tanggal"
            type="date"
            class="mt-1 block w-full"
            :value="old('tanggal', $isEdit ? $mutation->tanggal->format('Y-m-d') : now()->format('Y-m-d'))"
            required
        />
        <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="jumlah" value="Jumlah (Rp)" />
        <x-text-input
            id="jumlah"
            name="jumlah"
            type="text"
            inputmode="decimal"
            class="mt-1 block w-full"
            :value="old('jumlah', $isEdit ? $mutation->jumlah : '')"
            required
        />
        <x-input-error :messages="$errors->get('jumlah')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="keterangan" value="Keterangan (opsional)" />
        <textarea
            id="keterangan"
            name="keterangan"
            rows="3"
            class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        >{{ old('keterangan', $isEdit ? $mutation->keterangan : '') }}</textarea>
        <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>
            {{ $isEdit ? 'Perbarui Mutasi' : 'Simpan Mutasi' }}
        </x-primary-button>

        <a href="{{ route('cash-mutations.index') }}" class="text-sm text-gray-600 underline">
            Batal
        </a>
    </div>
</form>