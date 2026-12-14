@if ($orders->hasPages())
    <nav class="order-report-pagination" aria-label="Paginasi laporan pesanan">
        @if ($orders->onFirstPage())
            <span class="is-disabled" aria-disabled="true">Sebelumnya</span>
        @else
            <a href="{{ $orders->previousPageUrl() }}" rel="prev">Sebelumnya</a>
        @endif

        @foreach ($orders->getUrlRange(max(1, $orders->currentPage() - 2), min($orders->lastPage(), $orders->currentPage() + 2)) as $page => $url)
            <a href="{{ $url }}" @if ($page === $orders->currentPage()) class="is-current" aria-current="page" @endif>{{ $page }}</a>
        @endforeach

        @if ($orders->hasMorePages())
            <a href="{{ $orders->nextPageUrl() }}" rel="next">Berikutnya</a>
        @else
            <span class="is-disabled" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
