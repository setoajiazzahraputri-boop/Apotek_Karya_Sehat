<section class="payment-metrics" aria-label="Ringkasan verifikasi pembayaran">
    <article class="payment-metric-card">
        <p>Menunggu Verifikasi</p>
        <strong class="is-pending" data-payment-metric="pending">{{ $metrics['pending'] }}</strong>
    </article>
    <article class="payment-metric-card">
        <p>Disetujui hari ini</p>
        <strong class="is-approved" data-payment-metric="approved">{{ $metrics['approved'] }}</strong>
    </article>
    <article class="payment-metric-card">
        <p>Ditolak hari ini</p>
        <strong class="is-rejected" data-payment-metric="rejected">{{ $metrics['rejected'] }}</strong>
    </article>
</section>
