{{-- Sub view: ROE mini card — Simple, Total Return (highlight), Annualized (PRD Bab 7.1) --}}

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-invest-surface border border-invest-border rounded-lg p-4 text-center">
        <p class="text-sm text-invest-muted">Simple ROE</p>
        <p class="text-xl font-bold {{ $roe['roe_simple'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $roe['roe_simple'] >= 0 ? '+' : '' }}{{ number_format($roe['roe_simple'], 2) }}%
        </p>
    </div>

    <div class="bg-invest-surface border-2 border-invest-green rounded-lg p-4 text-center">
        <p class="text-sm text-invest-muted">Total Return ROE</p>
        <p class="text-xl font-bold {{ $roe['roe_total_return'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $roe['roe_total_return'] >= 0 ? '+' : '' }}{{ number_format($roe['roe_total_return'], 2) }}%
        </p>
    </div>

    <div class="bg-invest-surface border border-invest-border rounded-lg p-4 text-center">
        <p class="text-sm text-invest-muted">Annualized (CAGR)</p>
        <p class="text-xl font-bold {{ $roe['roe_annualized'] >= 0 ? 'text-invest-green' : 'text-invest-red' }}">
            {{ $roe['roe_annualized'] >= 0 ? '+' : '' }}{{ number_format($roe['roe_annualized'], 2) }}%
        </p>
    </div>

    <!--<div class="bg-invest-surface border border-invest-border rounded-lg p-4 text-center">
        <p class="text-sm text-invest-muted">PERFORMA</p>
        <p class="text-xl font-bold ">
            <a href="{{ route('performa.index') }}" class="text-sm text-invest-blue hover:underline">Portofolio </a>
        </p>
    </div>-->
    
    
</div>
<div class="mt-4 mb-6">
    <a href="{{ route('performa.index') }}"
       class="block w-full bg-invest-surface border border-invest-border rounded-lg p-4 text-center hover:border-invest-blue transition">

        <p class="text-sm text-invest-muted mb-2">
            PERFORMA
        </p>

        <p class="text-lg font-semibold text-invest-blue">
            Lihat Kinerja Portofolio →
        </p>

    </a>
</div>