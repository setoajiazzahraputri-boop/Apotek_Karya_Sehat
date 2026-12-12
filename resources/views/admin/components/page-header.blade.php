<header class="admin-page-header">
    <div>
        <h1>Dashboard Penjualan &amp;<br>Laporan Pesanan</h1>
        <p>Pantau omzet harian, antrean verifikasi resep dokter, dan sinkronisasi stok apotek.</p>
    </div>
    <div class="admin-header-actions">
        <form class="period-filter" method="GET" action="{{ route('admin.dashboard') }}">
            <label class="visually-hidden" for="dashboard-month">Pilih periode laporan</label>
            <select class="period-control" id="dashboard-month" name="month">
                @foreach ($availableMonths as $month => $label)
                    <option value="{{ $month }}" @selected($selectedMonth === $month)>
                        {{ $month === '2026-12' ? 'Bulan Ini (' . $label . ')' : $label }}
                    </option>
                @endforeach
            </select>
            <svg class="period-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 9 5 5 5-5"/></svg>
            <button class="visually-hidden" type="submit">Terapkan periode</button>
        </form>
        <a class="download-button" href="{{ route('admin.dashboard.report', ['month' => $selectedMonth]) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14"/></svg>
            <span>Unduh<br>Laporan</span>
        </a>
    </div>
</header>
