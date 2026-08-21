{{-- Sub view: daftar saham dengan aksi Edit Harga inline per baris (PRD Bab 7.1) --}}

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ticker</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Harga Terkini</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sumber</th>
                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Terkunci</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse ($stocks as $stock)
                <tr>
                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $stock->ticker }}</td>
                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stock->nama }}</td>
                    <td class="px-4 py-3 text-sm text-gray-500">{{ $stock->kategori->label() }}</td>
                    <td class="px-4 py-3 text-sm text-right text-gray-900 font-medium">
                        @if ($stock->stockPrice)
                            Rp{{ number_format($stock->stockPrice->harga, 0, ',', '.') }}
                        @else
                            <span class="text-gray-400">Belum diisi</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-500">
                        {{ $stock->stockPrice?->sumber->label() ?? '-' }}
                    </td>
                    <td class="px-4 py-3 text-sm text-center">
                        @if ($stock->stockPrice?->is_locked_manual)
                            <span class="text-amber-600" title="Terkunci dari update otomatis">🔒</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-sm text-right">
                        <button
                            type="button"
                            onclick="document.getElementById('edit-price-{{ $stock->id }}').classList.toggle('hidden')"
                            class="text-indigo-600 hover:underline"
                        >
                            Edit Harga
                        </button>
                    </td>
                </tr>
                <tr id="edit-price-{{ $stock->id }}" class="hidden bg-gray-50">
                    <td colspan="7" class="px-4 py-4">
                        @include('stocks.partials._price-form', ['stock' => $stock])
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">
                        Belum ada saham/aset yang ditambahkan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $stocks->links() }}
</div>