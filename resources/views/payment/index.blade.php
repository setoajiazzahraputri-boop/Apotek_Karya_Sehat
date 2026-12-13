@extends('layouts.app')

@section('title', 'Pembayaran - Apotek Karya Sehat')

@section('content')
<main class="auth-page">
    @include('components.main-navigation')

    <div class="checkout-steps-shell">
        <ol class="cart-steps cart-steps-horizontal">
            <li class="active">Checkout</li>
            <li class="active">Verifikasi Resep</li>
            <li class="current"><strong>Pembayaran</strong></li>
            <li>Pelacakan</li>
        </ol>
    </div>

    <div class="auth-area payment-page-content" style="max-width: 720px; margin: auto; display: flex; gap: 40px;">
        {{-- Ringkasan Pesanan --}}
        <section class="auth-panel" style="background: var(--green-100); flex: 1;">
            <h1>Ringkasan Pembayaran</h1>

            <ul>
                @foreach ($cart as $item)
                    <li style="display:flex; gap: 12px; align-items:center; margin-bottom:12px;">
                        <img src="{{ asset($item['image']) }}" alt="{{ $item['name'] }}" style="width:60px; height:60px; object-fit:cover; border-radius: 8px;">
                        <div>
                            <div><strong>{{ $item['name'] }}</strong></div>
                            <div>{{ $item['qty'] }} x Rp {{ number_format($item['price'], 0, ',', '.') }}</div>
                        </div>
                        <div style="margin-left:auto;">Rp {{ number_format($item['qty'] * $item['price'], 0, ',', '.') }}</div>
                    </li>
                @endforeach
            </ul>

            <p>Subtotal: Rp {{ number_format($subtotal, 0, ',', '.') }}</p>
            <p>Biaya Layanan: Rp {{ number_format($serviceFee, 0, ',', '.') }}</p>
            <p>Biaya Pengambilan: Gratis</p>
            <p><strong>Total: Rp {{ number_format($total, 0, ',', '.') }}</strong></p>
        </section>

        {{-- Form Pembayaran --}}
        <section class="auth-card" style="flex: 1;">
            <h2>Form Pembayaran</h2>

            @if ($errors->any())
                <div style="color: #b42318; margin-bottom: 12px;">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('pembayaran.proses') }}" method="POST" class="registration-form">
                @csrf

                <div class="form-field">
                    <label for="payment_method">Metode Pembayaran</label>
                    <select name="payment_method" id="payment_method" required>
                        <option value="bank_transfer" @selected(old('payment_method', 'bank_transfer') === 'bank_transfer')>Transfer Bank</option>
                        <option value="ewallet" @selected(old('payment_method') === 'ewallet')>E-Wallet</option>
                        <option value="cash" @selected(old('payment_method') === 'cash')>Tunai</option>
                    </select>
                    <p class="payment-method-note">Pilihan ini hanya untuk tampilan; pembayaran belum terhubung ke bank atau E-Wallet.</p>
                </div>

                <div class="form-field">
                    <label for="customer_name">Nama Pengambil</label>
                    <input type="text" name="customer_name" id="customer_name" value="{{ old('customer_name') }}" required>
                </div>

                <div class="form-field">
                    <label for="contact_number">Nomor WhatsApp</label>
                    <input type="text" name="contact_number" id="contact_number" value="{{ old('contact_number') }}" required>
                </div>

                <div class="form-field">
                    <label for="pickup_method">Metode Pengambilan</label>
                    <select name="pickup_method" id="pickup_method" required>
                        <option value="pickup" selected>Ambil di Apotek</option>
                        <option value="delivery">Antar</option> {{-- Bisa ditambah nanti --}}
                    </select>
                </div>

                <div class="form-field">
                    <label for="pickup_time">Waktu Pengambilan</label>
                    <select name="pickup_time" id="pickup_time" required>
                        <option value="segera" selected>Segera (16.00–18.00 WIB)</option>
                        <option value="besok">Besok</option> {{-- Contoh opsional --}}
                    </select>
                </div>

                <button type="submit" class="submit-button">Bayar Sekarang</button>
            </form>
        </section>
    </div>

    @include('components.main-footer')
</main>
@endsection
