<section class="sales-chart-card" aria-labelledby="sales-chart-title">
    <div class="chart-heading">
        <h2 id="sales-chart-title">Grafik Tren Penjualan Bulanan</h2>
        <p>Perbandingan Obat Bebas vs Obat Resep Dokter (dalam jutaan Rupiah)</p>
        <div class="chart-legend" aria-label="Legenda grafik">
            <span><i class="legend-free"></i>Obat Bebas</span>
            <span><i class="legend-prescription"></i>Obat Resep</span>
        </div>
    </div>
    <div class="dual-tone-chart" role="img" aria-label="Grafik batang penjualan untuk {{ $selectedMonthLabel }}">
        @foreach ($salesTrend as $point)
            <div class="chart-column" tabindex="0" aria-label="{{ $point['month'] }}: Obat Bebas Rp {{ $point['free'] }} juta, Obat Resep Rp {{ $point['prescription'] }} juta">
                <div class="chart-bars">
                    <span class="chart-bar free" style="height: {{ $point['free'] }}%">
                        <b>Rp {{ $point['free'] }} jt</b>
                    </span>
                    <span class="chart-bar prescription" style="height: {{ $point['prescription'] }}%">
                        <b>Rp {{ $point['prescription'] }} jt</b>
                    </span>
                </div>
                <span class="chart-month">{{ $point['month'] }}</span>
            </div>
        @endforeach
    </div>
</section>
