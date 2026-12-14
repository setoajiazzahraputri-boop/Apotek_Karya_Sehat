<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pesanan Apotek Karya Sehat - {{ $selectedPeriod }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm; }
        * { box-sizing: border-box; }
        body { width: 100%; margin: 0; color: #18241d; font-family: DejaVu Sans, sans-serif; font-size: 8px; }
        .report-container { width: 100%; max-width: 190mm; margin: 0 auto; }
        .report-header { padding: 12px 16px; border-radius: 7px; background: #0b4f26; color: #fff; }
        .report-brand { color: #d7eee0; font-size: 8px; letter-spacing: 1px; text-transform: uppercase; }
        h1 { margin: 6px 0 3px; font-size: 16px; line-height: 1.25; }
        .report-period { margin: 0; color: #edf7f0; font-size: 10px; }
        .report-filter { margin-top: 5px; color: #c9e3d2; font-size: 7px; }
        .report-created { margin-top: 3px; color: #c9e3d2; font-size: 7px; }
        .metrics { width: 100%; margin-top: 9px; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
        .metrics td { width: 25%; height: 54px; padding: 7px 6px; border: 1px solid #e1e7e3; border-radius: 5px; vertical-align: top; }
        .metrics td:not(:last-child) { border-right: 4px solid #fff; }
        .metric-label { display: block; min-height: 20px; color: #5a6b61; font-size: 6px; line-height: 1.35; }
        .metric-value { display: block; margin-top: 3px; color: #0f7a3a; font-size: 9px; font-weight: bold; line-height: 1.25; white-space: nowrap; }
        h2 { margin: 12px 0 6px; color: #0b4f26; font-size: 11px; page-break-after: avoid; }
        table.report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table th { padding: 5px 3px; background: #e9f5ee; color: #0b4f26; font-size: 6px; text-align: left; }
        .report-table td { padding: 4px 3px; border-bottom: 1px solid #e1e7e3; font-size: 6px; line-height: 1.35; overflow-wrap: break-word; vertical-align: top; }
        .report-table tr { page-break-inside: avoid; }
        .report-table .amount { text-align: right; white-space: nowrap; }
        .report-table .status-completed { color: #0f7a3a; }
        .report-table .status-processing,
        .report-table .status-verification,
        .report-table .status-awaiting_payment { color: #ac5b09; }
        .report-table .status-cancelled { color: #c63a3a; }
        .report-total { margin-top: 7px; padding: 7px 8px; border: 1px solid #cce4d4; border-radius: 5px; background: #f1faf4; color: #0b4f26; text-align: right; }
        .report-note { margin-top: 9px; padding-top: 5px; border-top: 1px solid #e1e7e3; color: #5a6b61; font-size: 6px; line-height: 1.4; }
    </style>
</head>
<body>
<main class="report-container">
    <header class="report-header">
        <div class="report-brand">Apotek Karya Sehat</div>
        <h1>Laporan Pesanan &amp; Rekap Transaksi</h1>
        <p class="report-period">Periode: {{ $selectedMonthLabel }}</p>
        <div class="report-filter">Status: {{ $selectedStatusLabel }}@if ($search !== '') · Pencarian: "{{ $search }}"@endif</div>
        <div class="report-created">Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</div>
    </header>

    <table class="metrics" role="presentation">
        <colgroup>
            <col style="width: 25%">
            <col style="width: 25%">
            <col style="width: 25%">
            <col style="width: 25%">
        </colgroup>
        <tr>
            <td><span class="metric-label">Total Pesanan Periode</span><strong class="metric-value">{{ number_format($metrics['orderCount'], 0, ',', '.') }}</strong></td>
            <td><span class="metric-label">Pesanan Selesai</span><strong class="metric-value">{{ number_format($metrics['completedCount'], 0, ',', '.') }} ({{ number_format($metrics['completionRate'], 1, ',', '.') }}%)</strong></td>
            <td><span class="metric-label">Dalam Proses / Verifikasi</span><strong class="metric-value">{{ number_format($metrics['inProgressCount'], 0, ',', '.') }}</strong></td>
            <td><span class="metric-label">Total Pendapatan</span><strong class="metric-value">Rp {{ number_format($metrics['revenue'], 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <h2>Daftar Rekap Pesanan ({{ number_format(count($orders), 0, ',', '.') }} data)</h2>
    <table class="report-table">
        <colgroup>
            <col style="width: 10%">
            <col style="width: 14%">
            <col style="width: 14%">
            <col style="width: 27%">
            <col style="width: 11%">
            <col style="width: 11%">
            <col style="width: 13%">
        </colgroup>
        <thead>
            <tr>
                <th>ID Pesanan</th>
                <th>Tanggal &amp; Waktu</th>
                <th>Pelanggan</th>
                <th>Ringkasan Obat</th>
                <th>Jenis</th>
                <th>Status</th>
                <th class="amount">Total Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>#{{ $order['id'] }}</td>
                    <td>{{ $order['date'] }}</td>
                    <td>{{ $order['customer'] }}</td>
                    <td>{{ $order['medicines'] }}</td>
                    <td>{{ $order['type'] }}</td>
                    <td class="status-{{ $order['status'] }}">{{ $statusLabels[$order['status']] }}</td>
                    <td class="amount">Rp {{ number_format($order['amount'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada pesanan yang sesuai dengan filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="report-total">Total Pendapatan Periode: <strong>Rp {{ number_format($metrics['revenue'], 0, ',', '.') }}</strong></div>
    <p class="report-note">Pendapatan mengecualikan pesanan yang dibatalkan dan nilainya disinkronkan dengan Ringkasan Penjualan pada dashboard. Laporan ini dibuat dari data pesanan yang tersimpan.</p>
</main>
</body>
</html>
