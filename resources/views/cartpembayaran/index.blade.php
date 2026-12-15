@extends('layouts.app') {{-- layout utama Anda --}}

@section('title', 'Keranjang & Pengambilan - Apotek Karya Sehat')

@section('content')
<main class="auth-page">
    @include('components.main-navigation')

    <div class="auth-area cart-checkout-area">
        <ol class="cart-steps cart-steps-horizontal">
            <li class="current"><strong>Checkout</strong></li>
            <li>Verifikasi Resep</li>
            <li>Pembayaran</li>
            <li>Pelacakan</li>
        </ol>

        {{-- Panel kiri: Daftar obat di keranjang --}}
        <section class="auth-panel cart-items-panel">
            <div class="cart-panel-heading">
                <h1>Keranjang & Pengambilan</h1>
                <a class="cart-add-medicine-button" href="{{ route('katalog.index') }}">Tambah Obat</a>
            </div>

            @if(session('success'))
                <div class="cart-panel-alert alert alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="cart-panel-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if(count($cart) > 0)
                <ul class="cart-items-list">
                    @foreach ($cart as $item)
                        <li class="cart-item-row">
                            <img class="cart-item-image" src="{{ asset($item['image']) }}" alt="{{ $item['name'] }}">
                            <div class="cart-item-info">
                                <p class="cart-item-name"><strong>{{ $item['name'] }}</strong></p>
                                <p class="cart-item-quantity">Rp {{ number_format($item['price'], 0, ',', '.') }} / item</p>
                            </div>
                            <div class="cart-item-quantity-controls" aria-label="Jumlah {{ $item['name'] }}">
                                <form method="POST" action="{{ route('keranjang.kuantitas', ['slug' => $item['slug']]) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="decrease">
                                    <button type="submit" class="cart-quantity-button" aria-label="Kurangi jumlah {{ $item['name'] }}">-</button>
                                </form>
                                <span aria-live="polite">{{ $item['qty'] }}</span>
                                <form method="POST" action="{{ route('keranjang.kuantitas', ['slug' => $item['slug']]) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="increase">
                                    <button type="submit" class="cart-quantity-button" aria-label="Tambah jumlah {{ $item['name'] }}">+</button>
                                </form>
                            </div>
                            <p class="cart-item-total">Rp {{ number_format($item['qty'] * $item['price'], 0, ',', '.') }}</p>
                        </li>
                    @endforeach
                </ul>

                @if($prescriptionPhoto)
                    <div class="cart-prescription">
                        <label>Foto Resep:</label>
                        <div class="cart-prescription-content">
                            <img class="cart-prescription-image" src="{{ $prescriptionPhotoUrl }}" alt="Resep">
                            <a href="{{ route('resep.verifikasi') }}" class="submit-button cart-prescription-resend">
                                Unggah Ulang
                            </a>
                        </div>
                    </div>
                @elseif ($requiresPrescription)
                    <p class="cart-prescription-warning">Harap unggah foto resep sebelum melanjutkan pembayaran.</p>
                @endif

                <div class="cart-pickup-details">
                    <h3>Metode Pengambilan</h3>
                    <p>Ambil di Apotek Karya Sehat – Kasir Resep (Purwokerto Selatan)</p>
                    <p>Nama: {{ session('order_data.customer_name', 'N/A') }}</p>
                    <p>WhatsApp: {{ session('order_data.contact_number', 'N/A') }}</p>
                    <p>Waktu Ambil: {{ session('order_data.pickup_time', 'Segera (16.00–18.00 WIB)') }}</p>
                </div>

            @else
                <p class="cart-empty-message">Keranjang Anda kosong.</p>
            @endif
            
        </section>

        {{-- Panel kanan: Ringkasan pembayaran --}}
        <section class="auth-card cart-summary-panel">
            <h2>Ringkasan Pesanan</h2>
            <dl>
                <dt>Subtotal</dt>
                <dd>Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                <dt>Biaya Layanan</dt>
                <dd>Rp {{ number_format($serviceFee, 0, ',', '.') }}</dd>
                <dt>Biaya Pengambilan</dt>
                <dd>Gratis</dd>
                <dt><strong>Total Pembayaran</strong></dt>
                <dd><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></dd>
            </dl>

            @if (! $requiresPrescription || $prescriptionPhoto)
                <a href="{{ route('pembayaran.index') }}" class="submit-button">Bayar</a>
            @elseif ($requiresPrescription)
                <a href="{{ route('resep.upload') }}" class="submit-button" style="background-color: var(--amber);">Unggah Resep</a>
            @endif
        </section>
    </div>

    @include('components.main-footer')
</main>
@endsection
