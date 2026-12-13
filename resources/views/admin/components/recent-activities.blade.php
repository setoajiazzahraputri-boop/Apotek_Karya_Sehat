<section class="recent-card" aria-labelledby="recent-title">
    <h2 id="recent-title">Aktivitas Terbaru</h2>
    <div class="activity-list">
        @foreach ($activities as $activity)
            <article class="activity-item">
                <div class="activity-copy">
                    <div class="activity-heading">
                        <strong class="activity-order-id">{{ $activity['id'] }}</strong>
                        <span class="activity-customer">• {{ $activity['customer'] }}</span>
                    </div>
                    <span>{{ $activity['item'] }}</span>
                    <small>{{ $activity['amount'] }}</small>
                </div>
                <span class="activity-badge {{ $activity['tone'] }}">{{ $activity['status'] }}</span>
            </article>
        @endforeach
    </div>
    <a class="view-all-button" href="{{ route('admin.orders') }}">
        <span>Lihat Semua Pesanan</span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
    </a>
</section>
