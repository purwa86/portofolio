<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-invest-text leading-tight">
            Edit Target — {{ $goal->nama }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-invest-surface border border-invest-border overflow-hidden shadow-sm sm:rounded-lg p-6">

                <form method="POST" action="{{ route('goals.update', $goal) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="icon" value="Icon (emoji)" />
                        <x-text-input
                            id="icon"
                            name="icon"
                            type="text"
                            class="mt-1 block w-24"
                            :value="old('icon', $goal->icon)"
                        />
                        <x-input-error :messages="$errors->get('icon')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="nama" value="Nama Goal" />
                        <x-text-input
                            id="nama"
                            name="nama"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('nama', $goal->nama)"
                            required
                        />
                        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="target_rp" value="Target (Rp)" />
                        <x-text-input
                            id="target_rp"
                            name="target_rp"
                            type="text"
                            inputmode="decimal"
                            class="mt-1 block w-full"
                            :value="old('target_rp', $goal->target_rp)"
                            required
                        />
                        <x-input-error :messages="$errors->get('target_rp')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="deadline" value="Deadline (opsional)" />
                        <x-text-input
                            id="deadline"
                            name="deadline"
                            type="date"
                            class="mt-1 block w-full"
                            :value="old('deadline', $goal->deadline?->format('Y-m-d'))"
                        />
                        <x-input-error :messages="$errors->get('deadline')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="catatan" value="Catatan (opsional)" />
                        <textarea
                            id="catatan"
                            name="catatan"
                            rows="3"
                            class="mt-1 block w-full bg-invest-surface-2 border-invest-border text-invest-text rounded-md shadow-sm focus:border-invest-green focus:ring-invest-green"
                        >{{ old('catatan', $goal->catatan) }}</textarea>
                        <x-input-error :messages="$errors->get('catatan')" class="mt-2" />
                    </div>

                    <div class="flex items-center gap-4">
                        <x-primary-button>Perbarui Target</x-primary-button>
                        <a href="{{ route('goals.index') }}" class="text-sm text-invest-muted underline">
                            Batal
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>