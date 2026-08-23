{{-- Sub view: daftar portofolio saham dengan 3 mode sorting (PRD Bab 7.1) --}}

<div class="bg-invest-surface border border-invest-border rounded-lg p-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-invest-text">
            Portofolio Saham ({{ count($holdings) }})
        </h3>
        <div class="flex gap-2 text-sm">
            <a href="{{ route('dashboard', ['sort' => 'pnl_percentage']) }}"
               class="px-3 py-1 rounded-full {{ $sortBy === 'pnl_percentage' ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
                P&L %
            </a>
            <a href="{{ route('dashboard', ['sort' => 'invested']) }}"
               class="px-3 py-1 rounded-full {{ $sortBy === 'invested' ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
                Invested
            </a>
            <!--<a href="{{ route('dashboard', ['sort' => 'ticker']) }}"
               class="px-3 py-1 rounded-full {{ $sortBy === 'ticker' ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-muted' }}">
                A-Z
            </a>-->
        </div>
    </div>

    <div class="divide-y divide-invest-border">
        @forelse ($holdings as $holding)
            <div class="py-3 flex items-center justify-between">
                <div>
                    <p class="font-semibold text-invest-text">{{ $holding['stock']->ticker }}</p>
                    <p class="text-xs text-invest-muted">
                        Rp{{ number_format($holding['avg_price'], 0, ',', '.') }} · {{ number_format($holding['lot'], 4, ',', '.') }} lot
                    </p>
                </div>
                <div class="text-right">
                    <p class="{{ $holding['pnl'] >= 0 ? 'text-invest-green' : 'text-invest-red' }} font-semibold">
                        {{ $holding['pnl'] >= 0 ? '+' : '' }}Rp{{ number_format($holding['pnl'], 0, ',', '.') }}
                    </p>
                    <p class="text-xs {{ $holding['pnl_percentage'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
                        {{ $holding['pnl_percentage'] >= 0 ? '+' : '' }}{{ number_format($holding['pnl_percentage'], 2) }}%
                    </p>
                </div>
            </div>
        @empty
            <p class="text-sm text-invest-muted py-8 text-center">Belum ada posisi saham aktif.</p>
        @endforelse
    </div>
</div>