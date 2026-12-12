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
                    <tr class="order-row {{ $selectedOrder['id'] === $order['id'] ? 'is-selected' : '' }}"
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
                            @if ($order['hasPrescription'])
                                <a class="order-action-button primary"
                                   href="{{ $orderUrl }}"
                                   data-order-link>
                                    Periksa Resep
                                </a>
                            @else
                                <button class="order-action-button secondary"
                                        type="button"
                                        data-process-order="{{ $order['id'] }}">
                                    Proses Kemas
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="orders-feedback" id="orders-feedback" role="status" aria-live="polite" hidden></p>
</section>
