{{-- Sub view: satu goal card dengan progress, sisa, estimasi, dan
     grafik proyeksi 5 tahun (PRD Bab 7.5). Chart menggantikan tabel
     teks sebelumnya — data sama persis dari GoalsProjectionService,
     murni perubahan presentasi. --}}

<div class="bg-invest-surface border border-invest-border rounded-lg p-6 mb-4">
    <div class="flex items-start justify-between mb-2">
        <div>
            <p class="text-lg font-semibold text-invest-text">
                {{ $item['goal']->icon }} {{ $item['goal']->nama }}
            </p>
            <p class="text-sm text-invest-muted">
                Target: Rp{{ number_format($item['goal']->target_rp, 0, ',', '.') }}
                @if ($item['goal']->deadline)
                    · Deadline: {{ $item['goal']->deadline->format('d M Y') }}
                @endif
            </p>
        </div>
        <span class="text-sm font-semibold px-3 py-1 rounded-full {{ $item['is_achieved'] ? 'bg-invest-green text-invest-bg' : 'bg-invest-surface-2 text-invest-blue' }}">
            {{ $item['progress'] }}%
        </span>
    </div>

    <p class="text-2xl font-bold {{ $item['is_achieved'] ? 'text-invest-green' : 'text-invest-text' }} mb-2">
        Rp{{ number_format($currentValue, 0, ',', '.') }}
    </p>

    <div class="w-full bg-invest-surface-2 rounded-full h-2 mb-3">
        <div class="bg-invest-green h-2 rounded-full" style="width: {{ $item['progress'] }}%"></div>
    </div>

    <div class="flex items-center justify-between text-sm text-invest-muted mb-4">
        @if ($item['is_achieved'])
            <span class="text-invest-green font-medium">🎉 Target tercapai!</span>
        @else
            <span>Sisa: Rp{{ number_format($item['sisa'], 0, ',', '.') }}</span>
            <span>
                @if ($item['estimasi_tahun'] === null)
                    Estimasi belum bisa dihitung (butuh growth positif)
                @else
                    ~{{ $item['estimasi_tahun'] }} thn lagi
                @endif
            </span>
        @endif
    </div>

    <div class="mb-4">
        <canvas id="goalChart{{ $item['goal']->id }}" height="120"></canvas>
        <p class="text-xs text-invest-muted mt-2 text-center">
            Proyeksi berdasarkan Annualized ROE saat ini ({{ number_format($annualGrowth, 2) }}%/tahun).
        </p>
    </div>

    <script>
        (function () {
            const ctx = document.getElementById('goalChart{{ $item['goal']->id }}');
            const projection = @json($item['proyeksi']);
            const target = {{ (float) $item['goal']->target_rp }};

            const labels = Object.keys(projection).map(y => y === '0' ? 'Sekarang' : '+' + y + ' thn');
            const values = Object.values(projection).map(v => parseFloat(v));

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Proyeksi Nilai',
                            data: values,
                            borderColor: '#22c55e',
                            backgroundColor: 'rgba(34, 197, 94, 0.1)',
                            fill: true,
                            tension: 0.3,
                            pointBackgroundColor: '#22c55e',
                        },
                        {
                            label: 'Target',
                            data: Array(labels.length).fill(target),
                            borderColor: '#f59e0b',
                            borderDash: [6, 4],
                            pointRadius: 0,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { labels: { color: '#f4f4f5', font: { size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': Rp' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: {
                                color: '#8b8b93',
                                callback: function (value) {
                                    return 'Rp' + (value / 1000000).toFixed(0) + 'jt';
                                }
                            },
                            grid: { color: '#2a2a2e' },
                        },
                        x: {
                            ticks: { color: '#8b8b93' },
                            grid: { color: '#2a2a2e' },
                        },
                    },
                },
            });
        })();
    </script>

    <div class="flex gap-4 text-sm">
        <a href="{{ route('goals.edit', $item['goal']) }}" class="text-invest-blue hover:underline">Edit</a>
        <form
            method="POST"
            action="{{ route('goals.destroy', $item['goal']) }}"
            onsubmit="return confirm('Yakin hapus target ini?');"
        >
            @csrf
            @method('DELETE')
            <button type="submit" class="text-invest-red hover:underline">Hapus</button>
        </form>
    </div>
</div>