<div class="order-report-toolbar">
    <form class="order-report-search" action="{{ route('admin.order-reports') }}" method="get">
        <input type="hidden" name="month" value="{{ $selectedMonth }}">
        <input type="hidden" name="year" value="{{ $selectedYear }}">
        <input type="hidden" name="status" value="{{ $selectedStatus }}">
        <img src="{{ asset('images/apotek/admin/report-search.svg') }}" alt="" aria-hidden="true">
        <label class="visually-hidden" for="order-report-search-input">Cari ID pesanan atau nama pelanggan</label>
        <input id="order-report-search-input" type="search" name="search" value="{{ $search }}" placeholder="Cari ID pesanan atau nama pelanggan...">
        <button type="submit">Cari</button>
    </form>

    <nav class="order-report-status-filters" aria-label="Filter cepat status pesanan">
        @foreach ($statusLabels as $statusValue => $statusLabel)
            <a @class(['order-report-status-filter', 'is-active' => $selectedStatus === $statusValue])
                href="{{ route('admin.order-reports', ['month' => $selectedMonth, 'year' => $selectedYear, 'status' => $statusValue, 'search' => $search]) }}"
                @if ($selectedStatus === $statusValue) aria-current="page" @endif>
                {{ $statusValue === 'all' ? 'Semua' : $statusLabel }}
                @if ($statusValue === 'all' || $statusValue === 'verification')
                    <span>{{ number_format($statusCounts[$statusValue], 0, ',', '.') }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</div>
