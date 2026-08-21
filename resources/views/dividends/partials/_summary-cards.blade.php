{{-- Sub view: 4 summary card Dividen (PRD Bab 7.3) --}}

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Total Dividen (All-time)</p>
        <p class="text-2xl font-bold text-invest-amber">Rp{{ number_format($summary['total_all_time'], 0, ',', '.') }}</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Dividen Tahun Ini</p>
        <p class="text-2xl font-bold text-invest-green">Rp{{ number_format($summary['total_tahun_ini'], 0, ',', '.') }}</p>
        <p class="text-xs {{ $summary['growth_percentage'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $summary['growth_percentage'] >= 0 ? '+' : '' }}{{ number_format($summary['growth_percentage'], 2) }}% vs tahun lalu
        </p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Rata-rata / Bulan</p>
        <p class="text-2xl font-bold text-invest-blue">Rp{{ number_format($summary['rata_rata_per_bulan'], 0, ',', '.') }}</p>
        <p class="text-xs text-invest-muted">Tahun berjalan</p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4">
        <p class="text-sm text-invest-muted">Saham Aktif</p>
        <p class="text-2xl font-bold text-invest-text">{{ $summary['saham_aktif_count'] }}</p>
        <p class="text-xs text-invest-muted">penghasil dividen</p>
    </div>
</div>