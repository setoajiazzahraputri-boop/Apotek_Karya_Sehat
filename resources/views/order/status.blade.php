@extends('layouts.app')

@section('title', 'Status Pesanan - Apotek Karya Sehat')

@section('content')
<main class="auth-page">
    @include('components.main-navigation')

    @if ($order)
        <div class="checkout-steps-shell">
            <ol class="cart-steps cart-steps-horizontal">
                <li class="active">Checkout</li>
                <li class="active">Verifikasi Resep</li>
                <li class="@if ($order['status'] === 'pending') current @elseif ($order['status'] === 'expired') expired @elseif (in_array($order['status'], ['paid', 'completed'])) active @endif">Pembayaran</li>
                <li @if ($order['status'] === 'completed') class="active" @endif>Pelacakan</li>
            </ol>
        </div>
    @endif

    <div class="auth-area status-page-content" style="max-width: 720px; margin: auto;">
        <section class="auth-panel status-order-panel" style="background: var(--green-100); padding: 24px;">
            <h1>Status Pesanan Anda</h1>

            @if ($order)
                @php
                    $statusLabels = [
                        'pending' => 'Menunggu pembayaran',
                        'expired' => 'Waktu pembayaran habis',
                        'completed' => 'Selesai, mohon ditunggu',
                    ];
                    $isCashPayment = ($order['payment_method'] ?? null) === 'cash';
                    $statusLabel = $isCashPayment && $order['status'] === 'pending'
                        ? 'Menunggu pembayaran di kasir apotek'
                        : ($statusLabels[$order['status']] ?? ucfirst($order['status']));
                @endphp

                <p><strong>Nama:</strong> {{ $order['customer_name'] }}</p>
                <p><strong>Nomor WhatsApp:</strong> {{ $order['contact_number'] }}</p>
                <p><strong>Metode Pengambilan:</strong> {{ ucwords($order['pickup_method']) }}</p>
                <p><strong>Waktu Ambil:</strong> {{ $order['pickup_time'] }}</p>
                <p><strong>Total Pembayaran:</strong> Rp {{ number_format($order['total'], 0, ',', '.') }}</p>
                <p><strong>Status:</strong> {{ $statusLabel }}</p>

                @if ($order['status'] === 'pending' && $paymentSecondsRemaining !== null)
                    <p id="payment-countdown" data-seconds-remaining="{{ $paymentSecondsRemaining }}">
                        Sisa waktu pembayaran: <strong data-countdown-value></strong>
                    </p>
                    <script>
                        (() => {
                            const countdown = document.getElementById('payment-countdown');
                            const value = countdown.querySelector('[data-countdown-value]');
                            let seconds = Number(countdown.dataset.secondsRemaining);

                            const updateCountdown = () => {
                                const minutes = Math.floor(seconds / 60);
                                const remainingSeconds = seconds % 60;
                                value.textContent = `${String(minutes).padStart(2, '0')}:${String(remainingSeconds).padStart(2, '0')}`;

                                if (seconds === 0) {
                                    window.location.reload();
                                    return;
                                }

                                seconds -= 1;
                                window.setTimeout(updateCountdown, 1000);
                            };

                            updateCountdown();
                        })();
                    </script>
                @elseif ($order['status'] === 'expired')
                    <p>Waktu pembayaran telah berakhir. Silakan mulai pembayaran kembali jika masih ingin melanjutkan pesanan.</p>
                    <a href="{{ route('pembayaran.index') }}" class="submit-button">Kembali ke pembayaran</a>
                @endif

                @if (($isCashPayment && $order['status'] === 'pending') || $order['status'] === 'completed')
                    <a href="{{ route('status.pesanan') }}" class="submit-button">Lacak Pesanan</a>
                @endif

            @else
                <p>Tidak ada data pesanan ditemukan.</p>
            @endif
        </section>

    </div>

    @include('components.main-footer')
</main>
@endsection
