<section class="order-report-metrics" aria-label="Ringkasan transaksi {{ $selectedMonthLabel }}">
    <article class="order-report-metric">
        <div class="order-report-metric-icon is-green">
            <img src="{{ asset('images/apotek/admin/report-orders.svg') }}" alt="" aria-hidden="true">
        </div>
        <div class="order-report-metric-copy">
            <span>Total Pesanan Periode</span>
            <strong>{{ number_format($metrics['orderCount'], 0, ',', '.') }}</strong>
            @if ($metrics['comparisonLabel'])
                <small class="is-positive">{{ $metrics['comparisonLabel'] }}</small>
            @endif
        </div>
    </article>

    <article class="order-report-metric">
        <div class="order-report-metric-icon is-green-soft">
            <img src="{{ asset('images/apotek/admin/report-completed.svg') }}" alt="" aria-hidden="true">
        </div>
        <div class="order-report-metric-copy">
            <span>Pesanan Selesai</span>
            <strong>{{ number_format($metrics['completedCount'], 0, ',', '.') }}</strong>
            <small>{{ number_format($metrics['completionRate'], 1, ',', '.') }}% dari pesanan terpilih</small>
        </div>
    </article>

    <article class="order-report-metric">
        <div class="order-report-metric-icon is-amber">
            <img src="{{ asset('images/apotek/admin/report-pending.svg') }}" alt="" aria-hidden="true">
        </div>
        <div class="order-report-metric-copy">
            <span>Dalam Proses / Verifikasi</span>
            <strong>{{ number_format($metrics['inProgressCount'], 0, ',', '.') }}</strong>
            <small class="is-warning">Perlu dipantau</small>
        </div>
    </article>

    <article class="order-report-metric">
        <div class="order-report-metric-icon is-orange">
            <img src="{{ asset('images/apotek/admin/report-revenue.svg') }}" alt="" aria-hidden="true">
        </div>
        <div class="order-report-metric-copy">
            <span>Total Pendapatan</span>
            <strong>Rp {{ number_format($metrics['revenue'], 0, ',', '.') }}</strong>
            <small>{{ $selectedMonthLabel }}</small>
        </div>
    </article>
</section>
