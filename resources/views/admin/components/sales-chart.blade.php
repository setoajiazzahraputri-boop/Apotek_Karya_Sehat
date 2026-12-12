<section class="sales-chart-card" aria-labelledby="sales-chart-title">
    <div class="chart-heading">
        <h2 id="sales-chart-title">Grafik Tren Penjualan Bulanan</h2>
        <p>Perbandingan Obat Bebas vs Obat Resep Dokter (dalam jutaan Rupiah)</p>
        <div class="chart-legend" aria-label="Legenda grafik">
            <span><i class="legend-free"></i>Obat Bebas</span>
            <span><i class="legend-prescription"></i>Obat Resep</span>
        </div>
    </div>
    <div class="dual-tone-chart" role="img" aria-label="Grafik batang penjualan untuk {{ $selectedMonthLabel }}" style="grid-template-columns: repeat({{ count($salesTrend) }}, minmax(36px, 1fr))">
        @foreach ($salesTrend as $point)
            <div class="chart-column" tabindex="0" aria-label="{{ $point['label'] }}: Obat Bebas Rp {{ $point['freeDisplay'] }} juta, Obat Resep Rp {{ $point['prescriptionDisplay'] }} juta">
                <div class="chart-bars">
                    <span class="chart-bar free" style="height: {{ $point['freeHeight'] }}%">
                        <b>Rp {{ $point['freeDisplay'] }} jt</b>
                    </span>
                    <span class="chart-bar prescription" style="height: {{ $point['prescriptionHeight'] }}%">
                        <b>Rp {{ $point['prescriptionDisplay'] }} jt</b>
                    </span>
                </div>
                <span class="chart-month">{{ $point['month'] }}</span>
            </div>
        @endforeach
    </div>
</section>
