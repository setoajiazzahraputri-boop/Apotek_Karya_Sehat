<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Apotek Karya Sehat — Laporan Penjualan &amp; Pesanan</title>
    <style>
        @page { size: A4 portrait; margin: 16mm 14mm; }
        * { box-sizing: border-box; }
        body { width: 100%; margin: 0; color: #18241d; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .report-container { width: 100%; max-width: 182mm; margin: 0 auto; }
        .report-header { padding: 14px 18px; border-radius: 8px; background: #0b4f26; color: #fff; }
        .report-brand { color: #d7eee0; font-size: 9px; letter-spacing: 1.2px; text-transform: uppercase; }
        h1 { margin: 7px 0 4px; font-size: 18px; line-height: 1.3; }
        .report-period { margin: 0; color: #edf7f0; font-size: 11px; }
        .report-created { margin-top: 5px; color: #c9e3d2; font-size: 8px; }
        h2 { margin: 16px 0 7px; color: #0b4f26; font-size: 12px; page-break-after: avoid; }
        .metrics { width: 100%; margin-top: 10px; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
        .metrics td { width: 25%; padding: 8px 7px; border: 1px solid #e1e7e3; border-radius: 6px; vertical-align: top; }
        .metrics td:not(:last-child) { border-right: 4px solid #fff; }
        .metric-label { display: block; min-height: 22px; color: #5a6b61; font-size: 7px; line-height: 1.35; }
        .metric-value { display: block; margin-top: 4px; color: #0f7a3a; font-size: 11px; font-weight: bold; }
        table.report-table { width: 100%; border-collapse: collapse; table-layout: fixed; page-break-inside: avoid; }
        .report-table th { padding: 6px 5px; background: #e9f5ee; color: #0b4f26; font-size: 7px; text-align: left; }
        .report-table td { padding: 5px; border-bottom: 1px solid #e1e7e3; font-size: 7px; line-height: 1.35; overflow-wrap: break-word; }
        .report-table .amount { text-align: right; white-space: nowrap; }
        .report-table .status { color: #ac5b09; }
        .report-table .selected-period td { background: #f1faf4; font-weight: bold; }
        .report-note { margin-top: 12px; padding-top: 6px; border-top: 1px solid #e1e7e3; color: #5a6b61; font-size: 7px; line-height: 1.4; page-break-inside: avoid; }
    </style>
</head>
<body>
<main class="report-container">
    <header class="report-header">
        <div class="report-brand">Apotek Karya Sehat</div>
        <h1>Apotek Karya Sehat — Laporan Penjualan &amp; Pesanan</h1>
        <p class="report-period">Periode: {{ $selectedMonthLabel }}</p>
        <div class="report-created">Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</div>
    </header>

    <table class="metrics" role="presentation">
        <tr>
            <td><span class="metric-label">Pesanan Masuk</span><strong class="metric-value">{{ number_format($metrics['orderCount'], 0, ',', '.') }}</strong></td>
            <td><span class="metric-label">Perlu Verifikasi Resep</span><strong class="metric-value">{{ number_format($metrics['verificationCount'], 0, ',', '.') }}</strong></td>
            <td><span class="metric-label">Status Sinkronisasi Stok</span><strong class="metric-value">{{ $metrics['syncStatus'] }} · {{ number_format($metrics['skuCount'], 0, ',', '.') }} SKU</strong></td>
            <td><span class="metric-label">Total Penjualan</span><strong class="metric-value">Rp {{ number_format($metrics['revenue'], 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <h2>Rekap Tren Penjualan</h2>
    <table class="report-table">
        <colgroup>
            <col style="width: 22%">
            <col style="width: 26%">
            <col style="width: 26%">
            <col style="width: 26%">
        </colgroup>
        <thead>
            <tr>
                <th>Periode</th>
                <th class="amount">Obat Bebas</th>
                <th class="amount">Obat Resep</th>
                <th class="amount">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($salesTrend as $point)
                <tr class="{{ $point['isSelected'] ? 'selected-period' : '' }}">
                    <td>{{ $point['label'] }}</td>
                    <td class="amount">Rp {{ number_format($point['free'], 0, ',', '.') }}</td>
                    <td class="amount">Rp {{ number_format($point['prescription'], 0, ',', '.') }}</td>
                    <td class="amount">Rp {{ number_format($point['total'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Aktivitas &amp; Pesanan Terbaru</h2>
    <table class="report-table">
        <colgroup>
            <col style="width: 16%">
            <col style="width: 24%">
            <col style="width: 28%">
            <col style="width: 14%">
            <col style="width: 18%">
        </colgroup>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>ID / Pelanggan</th>
                <th>Obat</th>
                <th>Status</th>
                <th class="amount">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($recentActivities as $activity)
                <tr>
                    <td>{{ $activity['date'] }}</td>
                    <td>{{ $activity['id'] }}<br>{{ $activity['customer'] }}</td>
                    <td>{{ $activity['item'] }}</td>
                    <td class="status">{{ $activity['status'] }}</td>
                    <td class="amount">{{ $activity['amount'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="report-note">Total penjualan pada ringkasan adalah total bulan terpilih dan nilainya sama dengan kolom Total pada baris yang disorot. Aktivitas pesanan merupakan sampel terbaru, bukan penjumlahan seluruh transaksi. Laporan ini menggunakan data mock dan perlu dihubungkan ke database/API.</p>
</main>
</body>
</html>
