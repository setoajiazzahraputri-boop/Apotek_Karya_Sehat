<section class="handover-queue-card" aria-label="Antrean pengambilan">
    <nav class="handover-filter-tabs" aria-label="Filter status pengambilan">
        <a class="handover-filter-tab {{ $selectedStatus === 'ready' ? 'is-active' : '' }}" href="{{ route('admin.pickup-handover', ['status' => 'ready']) }}" @if ($selectedStatus === 'ready') aria-current="page" @endif>
            Siap Diambil ({{ $filterCounts['ready'] }})
        </a>
        <a class="handover-filter-tab {{ $selectedStatus === 'preparing' ? 'is-active' : '' }}" href="{{ route('admin.pickup-handover', ['status' => 'preparing']) }}" @if ($selectedStatus === 'preparing') aria-current="page" @endif>
            Sedang Disiapkan ({{ $filterCounts['preparing'] }})
        </a>
        <a class="handover-filter-tab {{ $selectedStatus === 'completed' ? 'is-active' : '' }}" href="{{ route('admin.pickup-handover', ['status' => 'completed']) }}" @if ($selectedStatus === 'completed') aria-current="page" @endif>
            Selesai Diambil ({{ $filterCounts['completed'] }})
        </a>
    </nav>

    <div class="handover-table-card">
        <div class="handover-table-scroll">
            <table class="handover-table">
                <thead>
                    <tr>
                        <th scope="col">Pesanan</th>
                        <th scope="col">Penerima</th>
                        <th scope="col">Item Obat</th>
                        <th scope="col">Jadwal / Waktu Ambil</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody id="handover-queue">
                    @forelse ($orders as $order)
                        <tr class="handover-row {{ $selectedOrder && $order['id'] === $selectedOrder['id'] ? 'is-selected' : '' }}">
                            <th class="handover-order-id" scope="row"><a href="{{ route('admin.pickup-handover', ['status' => $selectedStatus, 'order' => $order['id']]) }}">#{{ $order['id'] }}</a></th>
                            <td>{{ $order['recipient'] }}</td>
                            <td>{{ $order['items'] }}</td>
                            <td>{{ $order['schedule'] }}</td>
                            <td><span class="handover-status-badge is-{{ $order['status'] }}">{{ $order['status'] === 'ready' ? 'Siap diambil' : ($order['status'] === 'preparing' ? 'Sedang disiapkan' : 'Selesai diambil') }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="handover-empty-state" colspan="5">Tidak ada pesanan pada status ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
