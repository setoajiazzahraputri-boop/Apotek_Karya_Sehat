<div class="order-report-table-scroll">
    <table class="order-report-table">
        <thead>
            <tr>
                <th scope="col">ID Pesanan</th>
                <th scope="col">Tanggal &amp; Waktu</th>
                <th scope="col">Pelanggan</th>
                <th scope="col">Ringkasan Obat</th>
                <th scope="col">Jenis</th>
                <th scope="col">Status</th>
                <th scope="col" class="order-report-amount-heading">Total Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <th scope="row" class="order-report-order-id">#{{ $order['id'] }}</th>
                    <td class="order-report-date">{{ $order['date'] }}</td>
                    <td class="order-report-customer">{{ $order['customer'] }}</td>
                    <td class="order-report-medicines">{{ $order['medicines'] }}</td>
                    <td>
                        <span @class(['order-report-type', 'is-prescription' => $order['type'] === 'Obat Resep'])>{{ $order['type'] }}</span>
                    </td>
                    <td>
                        <span @class([
                            'order-report-status',
                            'is-completed' => $order['status'] === 'completed',
                            'is-processing' => $order['status'] === 'processing',
                            'is-verification' => $order['status'] === 'verification',
                            'is-awaiting-payment' => $order['status'] === 'awaiting_payment',
                            'is-cancelled' => $order['status'] === 'cancelled',
                        ])>{{ $statusLabels[$order['status']] }}</span>
                    </td>
                    <td class="order-report-amount">
                        <span @class(['is-cancelled-amount' => $order['status'] === 'cancelled'])>Rp {{ number_format($order['amount'], 0, ',', '.') }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="order-report-empty-state" colspan="7">Tidak ada pesanan yang sesuai dengan filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<footer class="order-report-table-footer">
    <div class="order-report-footer-summary">
        <span>
            Menampilkan
            <strong>{{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }}</strong>
            dari <strong>{{ number_format($orders->total(), 0, ',', '.') }}</strong> pesanan
        </span>
        <span class="order-report-period-total">
            Total Periode
            <strong>Rp {{ number_format($metrics['revenue'], 0, ',', '.') }}</strong>
        </span>
    </div>
    @include('admin.order-reports.partials.pagination')
</footer>
