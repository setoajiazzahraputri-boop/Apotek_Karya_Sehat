<section class="payment-queue-card" aria-label="Antrean pembayaran">
    <nav class="payment-filter-tabs" aria-label="Filter status pembayaran">
        <a class="payment-filter-tab {{ $selectedStatus === 'pending' ? 'is-active' : '' }}" href="{{ route('admin.payment-verification', ['status' => 'pending']) }}" @if ($selectedStatus === 'pending') aria-current="page" @endif>
            Menunggu Verifikasi <span class="payment-filter-count" data-payment-filter-count="pending">{{ $metrics['pending'] }}</span>
        </a>
        <a class="payment-filter-tab {{ $selectedStatus === 'approved' ? 'is-active' : '' }}" href="{{ route('admin.payment-verification', ['status' => 'approved']) }}" @if ($selectedStatus === 'approved') aria-current="page" @endif>Disetujui</a>
        <a class="payment-filter-tab {{ $selectedStatus === 'rejected' ? 'is-active' : '' }}" href="{{ route('admin.payment-verification', ['status' => 'rejected']) }}" @if ($selectedStatus === 'rejected') aria-current="page" @endif>Ditolak</a>
        <a class="payment-filter-tab {{ $selectedStatus === 'all' ? 'is-active' : '' }}" href="{{ route('admin.payment-verification', ['status' => 'all']) }}" @if ($selectedStatus === 'all') aria-current="page" @endif>Semua</a>
    </nav>

    <div class="payment-table-card">
        <div class="payment-table-scroll">
            <table class="payment-table">
                <thead>
                    <tr>
                        <th scope="col">Pesanan</th>
                        <th scope="col">Pelanggan</th>
                        <th scope="col">Metode / Bank</th>
                        <th scope="col">Nominal</th>
                        <th scope="col">Diunggah</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody id="payment-queue">
                    @forelse ($payments as $payment)
                        <tr class="payment-row {{ $selectedPayment && $selectedPayment['id'] === $payment['id'] ? 'is-selected' : '' }}">
                            <th class="payment-order-id" scope="row"><a href="{{ route('admin.payment-verification', ['status' => $selectedStatus, 'payment' => $payment['id']]) }}">#{{ $payment['orderCode'] }}</a></th>
                            <td>{{ $payment['customer'] }}</td>
                            <td>{{ $payment['method'] }}</td>
                            <td class="payment-amount">Rp {{ number_format($payment['amount'], 0, ',', '.') }}</td>
                            <td>{{ $payment['uploadedAt'] }}</td>
                            <td><span class="payment-status-badge is-{{ $payment['status'] }}">{{ $payment['status'] === 'pending' ? 'Menunggu Verifikasi' : ($payment['status'] === 'approved' ? 'Disetujui' : 'Ditolak') }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="payment-empty-state" colspan="6">Belum ada pembayaran pada status ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
