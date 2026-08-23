{{-- Sub view: daftar saham dengan aksi Edit Harga inline per baris (PRD Bab 7.1) --}}

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-invest-border">
        <thead>
            <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Ticker</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Nama</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Kategori</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Harga Terkini</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Sumber</th>
                <th class="px-4 py-3 text-center text-xs font-medium text-invest-muted uppercase">Terkunci</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-invest-border">
            @forelse ($stocks as $stock)
                <tr>
                    <td class="px-4 py-3 text-sm font-medium text-invest-text">{{ $stock->ticker }}</td>
                    <td class="px-4 py-3 text-sm text-invest-text">{{ $stock->nama }}</td>
                    <td class="px-4 py-3 text-sm text-invest-muted">{{ $stock->kategori->label() }}</td>
                    <td class="px-4 py-3 text-sm text-right text-invest-text font-medium">
                        @if ($stock->stockPrice)
                            Rp{{ number_format($stock->stockPrice->harga, 0, ',', '.') }}
                        @else
                            <span class="text-invest-muted">Belum diisi</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-sm text-invest-muted">
                        {{ $stock->stockPrice?->sumber->label() ?? '-' }}
                    </td>
                    <td class="px-4 py-3 text-sm text-center">
                        @if ($stock->stockPrice?->is_locked_manual)
                            <span class="text-invest-amber" title="Terkunci dari update otomatis">🔒</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-sm text-right">
                        <button
                            type="button"
                            onclick="document.getElementById('edit-price-{{ $stock->id }}').classList.toggle('hidden')"
                            class="text-invest-blue hover:underline"
                        >
                            Edit Harga
                        </button>
                    </td>
                </tr>
                <tr id="edit-price-{{ $stock->id }}" class="hidden bg-invest-surface-2">
                    <td colspan="7" class="px-4 py-4">
                        @include('stocks.partials._price-form', ['stock' => $stock])
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-sm text-invest-muted">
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
