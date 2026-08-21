<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-invest-border">
        <thead>
            <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Tanggal</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Ticker</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-invest-muted uppercase">Aksi</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Lot</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Harga</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Total</th>
                <th class="px-4 py-3 text-right text-xs font-medium text-invest-muted uppercase">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-invest-border">
            @forelse ($transactions as $transaction)
                <tr>
                    <td class="px-4 py-3 text-sm text-invest-muted">
                        {{ $transaction->tanggal->format('d M Y') }}
                    </td>
                    <td class="px-4 py-3 text-sm font-medium text-invest-text">
                        <a href="{{ route('transactions.show', $transaction) }}" class="hover:underline">
                            {{ $transaction->stock->ticker }}
                        </a>
                    </td>
                    <td class="px-4 py-3 text-sm">
                        <span class="{{ $transaction->aksi->value === 'BUY' ? 'text-invest-green' : 'text-invest-red' }} font-semibold">
                            {{ $transaction->aksi->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-invest-text">
                        {{ number_format($transaction->lot, 4, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-invest-text">
                        Rp{{ number_format($transaction->harga, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 text-sm text-right text-invest-text">
                        Rp{{ number_format($transaction->total_termasuk_fee, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 text-sm text-right space-x-2">
                        <a href="{{ route('transactions.show', $transaction) }}" class="text-invest-muted hover:underline">
                            Detail
                        </a>
                        <a href="{{ route('transactions.edit', $transaction) }}" class="text-invest-blue hover:underline">
                            Edit
                        </a>
                        <form
                            method="POST"
                            action="{{ route('transactions.destroy', $transaction) }}"
                            class="inline"
                            onsubmit="return confirm('Yakin hapus transaksi ini? Portofolio akan dihitung ulang.');"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-invest-red hover:underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-sm text-invest-muted">
                        Belum ada transaksi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $transactions->links() }}
</div>