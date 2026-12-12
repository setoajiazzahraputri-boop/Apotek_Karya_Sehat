<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Apotek Karya Sehat — Laporan Penjualan &amp; Pesanan</title>
    <style>
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #18241d; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .report-header { padding: 18px 20px; border-radius: 10px; background: #0b4f26; color: #fff; }
        .report-brand { color: #d7eee0; font-size: 9px; letter-spacing: 1.2px; text-transform: uppercase; }
        h1 { margin: 8px 0 5px; font-size: 20px; line-height: 1.35; }
        .report-period { margin: 0; color: #edf7f0; font-size: 11px; }
        .report-created { margin-top: 5px; color: #c9e3d2; font-size: 8px; }
        h2 { margin: 22px 0 9px; color: #0b4f26; font-size: 13px; }
        .metrics { width: 100%; margin-top: 14px; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
        .metrics td { width: 25%; padding: 10px 8px; border: 1px solid #e1e7e3; border-radius: 7px; vertical-align: top; }
        .metrics td:not(:last-child) { border-right: 6px solid #fff; }
        .metric-label { display: block; min-height: 24px; color: #5a6b61; font-size: 8px; line-height: 1.4; }
        .metric-value { display: block; margin-top: 5px; color: #0f7a3a; font-size: 13px; font-weight: bold; }
        table.report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table th { padding: 8px 7px; background: #e9f5ee; color: #0b4f26; font-size: 8px; text-align: left; }
        .report-table td { padding: 7px; border-bottom: 1px solid #e1e7e3; font-size: 8px; line-height: 1.45; overflow-wrap: break-word; }
        .report-table .amount { text-align: right; white-space: nowrap; }
        .report-table .status { color: #ac5b09; }
        .report-table .selected-period td { background: #f1faf4; font-weight: bold; }
        .report-note { margin-top: 18px; padding-top: 8px; border-top: 1px solid #e1e7e3; color: #5a6b61; font-size: 8px; }
    </style>
</head>
<body>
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
</body>
</html>
