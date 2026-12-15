@extends('layouts.app')

@section('title', 'Status Pesanan - Apotek Karya Sehat')

@section('content')
<main class="auth-page">
    @include('components.main-navigation')

    @php
        $statusLabels = [
            'pending' => 'Menunggu pembayaran',
            'awaiting_prescription_review' => 'Menunggu verifikasi resep',
            'awaiting_payment_verification' => 'Menunggu verifikasi pembayaran',
            'awaiting_payment' => 'Menunggu pembayaran',
            'processing' => 'Sedang disiapkan',
            'ready_for_pickup' => 'Siap diambil',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $paymentLabels = [
            'unpaid' => 'Belum dibayar',
            'pending_verification' => 'Menunggu verifikasi',
            'paid' => 'Lunas',
            'rejected' => 'Ditolak',
            'refunded' => 'Dikembalikan',
        ];
        $paymentMethodLabels = [
            'bank_transfer' => 'Transfer Bank',
            'ewallet' => 'E-Wallet',
            'cash' => 'Tunai di Apotek',
        ];
        $paymentRecordLabels = [
            'pending' => 'Menunggu verifikasi admin',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'refunded' => 'Dikembalikan',
        ];
        $prescriptionLabels = [
            'not_required' => 'Tidak memerlukan resep',
            'pending' => 'Menunggu verifikasi resep',
            'approved' => 'Resep disetujui',
            'rejected' => 'Resep ditolak',
            'resubmission_requested' => 'Menunggu unggah ulang resep',
        ];
        $paymentStatuses = ['pending', 'awaiting_payment', 'awaiting_payment_verification'];
        $trackingStatuses = ['processing', 'ready_for_pickup', 'completed'];
    @endphp

    <div class="checkout-steps-shell">
        <ol class="cart-steps cart-steps-horizontal">
            <li class="active">Checkout</li>
            <li class="{{ in_array($order['prescription_status'], ['not_required', 'approved'], true) ? 'active' : '' }}">Verifikasi Resep</li>
            <li class="{{ in_array($order['status'], $paymentStatuses, true) ? 'current' : (in_array($order['status'], $trackingStatuses, true) ? 'active' : '') }}">Pembayaran</li>
            <li class="{{ in_array($order['status'], $trackingStatuses, true) ? 'active' : '' }}">Pelacakan</li>
        </ol>
    </div>

    <div class="auth-area status-page-content" style="max-width: 720px; margin: auto;">
        <section class="auth-panel status-order-panel" style="background: var(--green-100); padding: 24px;">
            <h1>Status Pesanan Anda</h1>
            @if (session('success'))
                <p role="status">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <p><strong>Kode Pesanan:</strong> {{ $order['code'] }}</p>
            <p><strong>Nama:</strong> {{ $order['customer_name'] }}</p>
            <p><strong>Nomor WhatsApp:</strong> {{ $order['contact_number'] }}</p>
            <p><strong>Metode Pengambilan:</strong> {{ ucwords($order['pickup_method']) }}</p>
            <p><strong>Waktu Ambil:</strong> {{ $order['pickup_time'] }}</p>
            <p><strong>Total Pembayaran:</strong> Rp {{ number_format($order['total'], 0, ',', '.') }}</p>
            <p><strong>Status Pesanan:</strong> {{ $statusLabels[$order['status']] ?? ucfirst(str_replace('_', ' ', $order['status'])) }}</p>
            <p><strong>Status Pembayaran:</strong> {{ $paymentLabels[$order['payment_status']] ?? $order['payment_status'] }}</p>
            @if ($order['payment_method'])
                <p><strong>Metode Pembayaran:</strong> {{ $paymentMethodLabels[$order['payment_method']] ?? $order['payment_method'] }}</p>
            @endif
            @if ($order['payment_record_status'])
                <p><strong>Status Bukti Pembayaran:</strong> {{ $paymentRecordLabels[$order['payment_record_status']] ?? $order['payment_record_status'] }}</p>
            @endif
            <p><strong>Status Resep:</strong> {{ $prescriptionLabels[$order['prescription_status']] ?? $order['prescription_status'] }}</p>
            @if ($order['payment_proof_uploaded'])
                <p>Bukti pembayaran sudah tersimpan secara privat.</p>
            @endif

            <h2>Obat dalam Pesanan</h2>
            <ul>
                @foreach ($order['items'] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            @if ($order['can_upload_payment_proof'])
                <section aria-labelledby="payment-proof-heading">
                    <h2 id="payment-proof-heading">Unggah Bukti Pembayaran</h2>
                    <p>Pilih bukti transfer bank atau E-Wallet. Berkas hanya dapat dilihat oleh petugas apotek.</p>
                    <form method="post" action="{{ route('status.pesanan.payment-proof', $order['id']) }}" enctype="multipart/form-data">
                        @csrf
                        @if (in_array($order['payment_method'], ['bank_transfer', 'ewallet'], true))
                            <input type="hidden" name="payment_method" value="{{ $order['payment_method'] }}">
                        @else
                            <label for="payment_method">Metode Pembayaran</label>
                            <select name="payment_method" id="payment_method" required>
                                <option value="">Pilih metode pembayaran</option>
                                <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Transfer Bank</option>
                                <option value="ewallet" @selected(old('payment_method') === 'ewallet')>E-Wallet</option>
                            </select>
                        @endif
                        <label for="payment_proof">Berkas bukti (JPG, PNG, atau PDF; maks. 5 MB)</label>
                        <input type="file" name="payment_proof" id="payment_proof" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
                        <button type="submit" class="submit-button">Kirim Bukti Pembayaran</button>
                    </form>
                </section>
            @elseif ($order['payment_method'] === 'cash' && $order['payment_status'] !== 'paid')
                <p>Pembayaran tunai dilakukan langsung di apotek.</p>
            @endif

            @if ($order['status'] === 'completed')
                <a href="{{ route('status.pesanan.detail', $order['id']) }}" class="submit-button">Lacak Pesanan</a>
            @endif
        </section>
    </div>

    @include('components.main-footer')
</main>
@endsection
