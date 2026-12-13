<header class="admin-page-header">
    <div>
        <h1>Dashboard Penjualan &amp;<br>Laporan Pesanan</h1>
        <p>Pantau omzet harian, antrean verifikasi resep dokter, dan sinkronisasi stok apotek.</p>
    </div>
    <div class="admin-header-actions">
        <form class="period-filter" method="GET" action="{{ route('admin.dashboard') }}">
            <label class="period-field" for="dashboard-month">
                <span>Bulan</span>
                <select class="period-control" id="dashboard-month" name="month" aria-label="Pilih bulan laporan">
                    @foreach ($availableMonths as $month => $label)
                        <option value="{{ $month }}" @selected((int) $selectedMonth === (int) $month)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="period-field year-field" for="dashboard-year">
                <span>Tahun</span>
                <select class="period-control" id="dashboard-year" name="year" aria-label="Pilih tahun laporan">
                    @foreach ($availableYears as $year)
                        <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <button class="visually-hidden" type="submit">Terapkan periode</button>
        </form>
        <a class="download-button" href="{{ route('admin.dashboard.report', ['month' => $selectedMonth, 'year' => $selectedYear]) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14"/></svg>
            <span>Unduh<br>Laporan</span>
        </a>
    </div>
</header>
