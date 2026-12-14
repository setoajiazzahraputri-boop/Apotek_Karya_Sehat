<section class="orders-table-card" aria-label="Daftar pesanan masuk">
    <div class="orders-table-scroll">
        <table class="orders-table">
            <thead>
                <tr>
                    <th scope="col">ID Pesanan</th>
                    <th scope="col">Pelanggan</th>
                    <th scope="col">Obat Dipesan</th>
                    <th scope="col">Lampiran Resep</th>
                    <th scope="col">Pembayaran</th>
                    <th scope="col" class="orders-action-heading">Aksi APJ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    @php($orderUrl = route('admin.orders', ['order' => $order['id']]) . '#verification-panel')
                    <tr class="order-row {{ $selectedOrder && $selectedOrder['id'] === $order['id'] ? 'is-selected' : '' }}"
                        data-order-url="{{ $orderUrl }}"
                        tabindex="0"
                        aria-label="Pilih pesanan {{ $order['id'] }} untuk pemeriksaan">
                        <th scope="row"><span class="order-id">#{{ $order['id'] }}</span></th>
                        <td>{{ $order['customer'] }}</td>
                        <td>{{ $order['medicine'] }}</td>
                        <td>
                            @if ($order['hasPrescription'])
                                <span class="order-badge prescription-badge">
                                    <img src="{{ asset('images/apotek/admin/gallery.svg') }}" alt="" aria-hidden="true">
                                    {{ $order['prescriptionStatus'] }}
                                </span>
                            @else
                                <span class="order-free-label">{{ $order['prescriptionStatus'] }}</span>
                            @endif
                        </td>
                        <td><span class="order-badge payment-badge {{ $order['paymentTone'] }}">{{ $order['paymentStatus'] }}</span></td>
                        <td class="orders-action-cell">
                            @if ($order['canReviewPrescription'])
                                <a class="order-action-button primary"
                                   href="{{ $orderUrl }}"
                                   data-order-link>
                                    Periksa Resep
                                </a>
                            @elseif ($order['canProcess'])
                                <form method="post" action="{{ route('admin.orders.process', $order['id']) }}">
                                    @csrf
                                    <button class="order-action-button secondary" type="submit">Proses Kemas</button>
                                </form>
                            @else
                                <span class="order-free-label">{{ $order['statusLabel'] }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if (session('status'))
        <p class="orders-feedback" role="status" aria-live="polite">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="orders-feedback is-warning" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
</section>
