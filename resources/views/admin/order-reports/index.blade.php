@extends('admin.layouts.app')

@section('title', 'Laporan Pesanan - Admin Apotek Karya Sehat')

@section('content')
    <main class="admin-workspace order-report-workspace">
        <header class="order-report-header">
            <div class="order-report-heading">
                <h1>Laporan Pesanan &amp; Rekap Transaksi</h1>
                <p>Rekap riwayat pesanan, status transaksi, dan pendapatan apotek per bulan.</p>
            </div>

            <div class="order-report-header-actions">
                <form class="order-report-period-controls" action="{{ route('admin.order-reports') }}" method="get" data-order-report-period-form>
                    <label class="order-report-select">
                        <span>Bulan</span>
                        <select name="month" aria-label="Bulan laporan">
                            @foreach ($availableMonths as $monthNumber => $monthName)
                                <option value="{{ $monthNumber }}" @selected((int) $selectedMonth === (int) $monthNumber)>{{ $monthName }}</option>
                            @endforeach
                        </select>
                        <img src="{{ asset('images/apotek/admin/report-chevron-down.svg') }}" alt="" aria-hidden="true">
                    </label>
                    <label class="order-report-select">
                        <span>Tahun</span>
                        <select name="year" aria-label="Tahun laporan">
                            @foreach ($availableYears as $year)
                                <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                        <img src="{{ asset('images/apotek/admin/report-chevron-down.svg') }}" alt="" aria-hidden="true">
                    </label>
                    <label class="order-report-select order-report-select-status">
                        <span>Status</span>
                        <select name="status" aria-label="Filter status laporan">
                            @foreach ($statusLabels as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}" @selected($selectedStatus === $statusValue)>{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                        <img src="{{ asset('images/apotek/admin/report-chevron-down.svg') }}" alt="" aria-hidden="true">
                    </label>
                    <input type="hidden" name="search" value="{{ $search }}">
                    <button class="order-report-apply-button" type="submit">Terapkan</button>
                </form>

                <a class="order-report-download-button" href="{{ route('admin.order-reports.pdf', ['month' => $selectedMonth, 'year' => $selectedYear, 'status' => $selectedStatus, 'search' => $search]) }}">
                    <img src="{{ asset('images/apotek/admin/report-download.svg') }}" alt="" aria-hidden="true">
                    <span>Unduh Laporan PDF</span>
                </a>
            </div>
        </header>

        @include('admin.order-reports.partials.metrics')

        <section class="order-report-card" aria-labelledby="order-report-list-heading">
            <div class="order-report-card-heading">
                <div>
                    <h2 id="order-report-list-heading">Daftar Rekap Pesanan</h2>
                    <p>{{ $selectedMonthLabel }} · Data dari pesanan yang tersimpan</p>
                </div>
            </div>

            @include('admin.order-reports.partials.toolbar')
            @include('admin.order-reports.partials.table')
        </section>
    </main>
@endsection
