{{-- Sub view: riwayat dividen dengan filter tahun (PRD Bab 7.3) --}}

<div class="flex gap-2 mb-4">
    <a href="{{ route('dividends.index') }}"
       class="px-3 py-1 rounded-full text-sm {{ ! $year ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
        Semua
    </a>
    @foreach ($availableYears as $y)
        <a href="{{ route('dividends.index', ['year' => $y]) }}"
           class="px-3 py-1 rounded-full text-sm {{ (string) $year === (string) $y ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
            {{ $y }}
        </a>
    @endforeach
</div>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-invest-border">
        <thead>
            <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Tanggal</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Ticker</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">DPS</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Lot</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Total Diterima</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-invest-border">
            @forelse ($dividends as $dividend)
                <tr>
                    <td class="px-4 py-3 text-sm text-invest-muted">{{ $dividend->tanggal->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-sm font-medium text-invest-text">{{ $dividend->stock->ticker }}</td>
                    <td class="px-4 py-3 text-sm text-right text-invest-text">Rp{{ number_format($dividend->dps, 2, ',', '.') }}</td>
                    <td class="px-4 py-3 text-sm text-right text-invest-text">{{ number_format($dividend->lot, 4, ',', '.') }}</td>
                    <td class="px-4 py-3 text-sm text-right font-semibold text-invest-green">
                        +Rp{{ number_format($dividend->total_diterima, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 text-sm text-right space-x-2">
                        <a href="{{ route('dividends.edit', $dividend) }}" class="text-invest-blue hover:underline">Edit</a>
                        <form
                            method="POST"
                            action="{{ route('dividends.destroy', $dividend) }}"
                            class="inline"
                            onsubmit="return confirm('Yakin hapus catatan dividen ini?');"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-invest-red hover:underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-sm text-invest-muted">
                        Belum ada catatan dividen.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $dividends->links() }}
</div>