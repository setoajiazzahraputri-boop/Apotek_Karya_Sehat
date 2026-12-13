<section class="sales-chart-card" aria-labelledby="sales-chart-title">
    <div class="chart-heading">
        <h2 id="sales-chart-title">Grafik Tren Penjualan Bulanan</h2>
        <p>Perbandingan Obat Bebas vs Obat Resep Dokter (nilai di atas Rp 1 juta ditampilkan dalam juta)</p>
        <div class="chart-legend" aria-label="Legenda grafik">
            <span><i class="legend-free"></i>Obat Bebas</span>
            <span><i class="legend-prescription"></i>Obat Resep</span>
        </div>
    </div>
    <div class="dual-tone-chart" role="img" aria-label="Grafik batang penjualan untuk {{ $selectedMonthLabel }}" style="grid-template-columns: repeat({{ count($salesTrend) }}, minmax(36px, 1fr))">
        @foreach ($salesTrend as $point)
            <div class="chart-column" tabindex="0" aria-label="{{ $point['label'] }}: Obat Bebas {{ $point['freeDisplay'] }}, Obat Resep {{ $point['prescriptionDisplay'] }}">
                <div class="chart-bars">
                    <span @class(['chart-bar', 'free', 'is-empty' => $point['free'] === 0]) style="height: {{ $point['freeHeight'] }}%"></span>
                    <span @class(['chart-bar', 'prescription', 'is-empty' => $point['prescription'] === 0]) style="height: {{ $point['prescriptionHeight'] }}%"></span>
                </div>
                @if ($point['free'] > 0 || $point['prescription'] > 0)
                    <div class="chart-tooltip">
                        @if ($point['free'] > 0)
                            <span>Obat Bebas: <b>{{ $point['freeDisplay'] }}</b></span>
                        @endif
                        @if ($point['prescription'] > 0)
                            <span>Obat Resep: <b>{{ $point['prescriptionDisplay'] }}</b></span>
                        @endif
                    </div>
                @endif
                <span class="chart-month">{{ $point['month'] }}</span>
            </div>
        @endforeach
    </div>
</section>
