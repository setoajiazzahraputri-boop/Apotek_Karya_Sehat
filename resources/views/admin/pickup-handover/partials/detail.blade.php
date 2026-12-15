@if ($selectedOrder)
<aside class="handover-detail-panel" id="handover-detail-panel" aria-label="Detail serah terima terpilih">
    <div class="handover-detail-header">
        <h2 id="handover-detail-heading">Serah Terima #{{ $selectedOrder['id'] }}</h2>
        <span class="handover-status-badge is-{{ $selectedOrder['status'] }}" id="handover-detail-status">{{ $selectedOrder['status'] === 'ready' ? 'Siap diambil' : ($selectedOrder['status'] === 'preparing' ? 'Sedang disiapkan' : 'Selesai diambil') }}</span>
    </div>

    <dl class="handover-summary-list">
        <div><dt>Penerima</dt><dd data-handover-value="recipient">{{ $selectedOrder['recipient'] }}</dd></div>
        <div><dt>WhatsApp</dt><dd class="handover-phone" data-handover-value="phone">{{ $selectedOrder['phone'] }}</dd></div>
        <div><dt>Status Pembayaran</dt><dd class="is-positive" data-handover-value="paymentStatus">{{ $selectedOrder['paymentStatus'] }}</dd></div>
        <div><dt>Resep</dt><dd class="is-positive" data-handover-value="prescriptionStatus">{{ $selectedOrder['prescriptionStatus'] }}</dd></div>
        <div><dt>{{ $selectedOrder['completed'] ? 'Waktu Serah Terima' : 'Jadwal Ambil' }}</dt><dd data-handover-value="schedule">{{ $selectedOrder['schedule'] }}</dd></div>
        <div><dt>Lokasi Serah Terima</dt><dd data-handover-value="location">{{ $selectedOrder['location'] }}</dd></div>
        <div><dt>Catatan Pengambilan</dt><dd data-handover-value="pickupNote">{{ $selectedOrder['pickupNote'] }}</dd></div>
    </dl>

    @if ($selectedOrder['status'] === 'preparing')
        <form class="handover-ready-form" method="post" action="{{ route('admin.pickup-handover.ready', $selectedOrder['id']) }}">
            @csrf
            <button class="handover-action-button is-complete" type="submit" @disabled(!$selectedOrder['canMarkReady'])>Tandai Siap Diambil</button>
        </form>
        @unless ($selectedOrder['canMarkReady'])
            <p class="handover-action-hint">Pembayaran harus lunas dan resep harus terverifikasi sebelum pesanan siap diambil.</p>
        @endunless
    @elseif (!$selectedOrder['completed'])
        <form class="handover-complete-form" method="post" action="{{ route('admin.pickup-handover.complete', $selectedOrder['id']) }}">
            @csrf
            <section class="handover-checklist" aria-labelledby="handover-checklist-heading">
                <h3 id="handover-checklist-heading">Daftar periksa penyerahan obat</h3>
                <label><input type="checkbox" name="checks[]" value="order-code"><span>Kode pesanan sesuai</span></label>
                <label><input type="checkbox" name="checks[]" value="recipient-identity"><span>Resep asli / identitas penerima diperiksa</span></label>
                <label><input type="checkbox" name="checks[]" value="usage-instructions"><span>Edukasi aturan pakai sudah dijelaskan</span></label>
            </section>
            @error('checks') <p class="handover-feedback is-error" role="alert">{{ $message }}</p> @enderror
            <button class="handover-action-button is-complete" type="submit" @disabled(!$selectedOrder['canComplete'])>Tandai Pesanan Diambil Selesai</button>
        </form>

        <form class="handover-reminder-form" method="post" action="{{ route('admin.pickup-handover.reminder', $selectedOrder['id']) }}" target="_blank">
            @csrf
            <button class="handover-action-button is-remind" type="submit" @disabled($selectedOrder['status'] !== 'ready')>Catat Permintaan Pengingat WhatsApp</button>
        </form>
        <p class="handover-action-hint">
            @if ($selectedOrder['reminderRequestedAt'])
                Permintaan terakhir dicatat {{ $selectedOrder['reminderRequestedAt'] }}. WhatsApp membuka pesan siap kirim dan tidak mengirim otomatis.
            @else
                Permintaan akan dicatat ke database dan membuka WhatsApp dengan pesan siap kirim.
            @endif
        </p>
    @else
        <p class="handover-action-hint">Serah terima tersimpan pada {{ $selectedOrder['schedule'] }}.</p>
    @endif
</aside>
@else
    <aside class="handover-detail-panel" aria-label="Detail serah terima">
        <h2>Belum ada pesanan pengambilan</h2>
        <p>Pesanan siap diambil akan tampil di sini.</p>
    </aside>
@endif
