<section class="handover-metrics" aria-label="Ringkasan pengambilan">
    <article class="handover-metric-card">
        <p>Sedang disiapkan</p>
        <strong class="is-preparing" data-handover-metric="preparing">{{ $metrics['preparing'] }}</strong>
    </article>
    <article class="handover-metric-card">
        <p>Siap diambil di loket</p>
        <strong class="is-ready" data-handover-metric="ready">{{ $metrics['ready'] }}</strong>
    </article>
    <article class="handover-metric-card">
        <p>Selesai diambil hari ini</p>
        <strong class="is-completed" data-handover-metric="completedToday">{{ $metrics['completedToday'] }}</strong>
    </article>
</section>
