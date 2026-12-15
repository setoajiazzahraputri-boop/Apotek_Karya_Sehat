<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f7faf3">
        <title>{{ $medicine['name'] }} — Apotek Karya Sehat</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&family=Material+Symbols+Outlined:wght,FILL,GRAD@700,0,0&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
        <link rel="stylesheet" href="{{ asset('css/detail.css') }}">
    </head>
    <body class="landing-page medicine-detail-page">
        <div class="site-shell">
            @include('components.main-navigation')

            <main class="medicine-detail-main">
                <a class="detail-back-link" href="{{ route('katalog.index') }}">
                    <img src="{{ asset('images/apotek/detail/back.svg') }}" alt="" aria-hidden="true">
                    <span>Kembali ke Daftar Obat</span>
                </a>

                @if (session('success'))
                    <p class="detail-alert detail-alert-success" role="status">{{ session('success') }}</p>
                @endif

                @if ($errors->any())
                    <div class="detail-alert detail-alert-error" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="medicine-detail-grid">
                    <article class="medicine-detail-card medicine-information-card">
                        <div class="medicine-package-panel">
                            <span class="medicine-package-icon" aria-hidden="true">
                                <span class="material-symbols-outlined">medication</span>
                            </span>
                            <p>{{ $medicine['package_caption'] }}</p>
                        </div>

                        <div class="medicine-information">
                            <div class="medicine-detail-badges">
                                @if ($medicine['stock'] > 0)
                                    <span class="detail-badge detail-stock-available">Tersedia ({{ (int) $medicine['stock'] }} {{ $medicine['unit'] }})</span>
                                @else
                                    <span class="detail-badge detail-stock-empty">Stok Habis</span>
                                @endif

                                @if ($medicine['is_prescription'])
                                    <span class="detail-badge detail-prescription-badge">Wajib Resep Dokter</span>
                                    <span class="detail-badge detail-fulfillment-badge">
                                        <img src="{{ asset('images/apotek/detail/pharmacy.svg') }}" alt="" aria-hidden="true">
                                        Hanya Ambil di Apotek
                                    </span>
                                @else
                                    <span class="detail-badge detail-otc-badge">Obat Bebas</span>
                                    <span class="detail-badge detail-fulfillment-badge">Kirim Kurir / Ambil di Apotek</span>
                                @endif
                            </div>

                            <h1>{{ $medicine['name'] }}</h1>
                            <p class="medicine-therapeutic-description">{{ $medicine['therapeutic_description'] }}</p>
                        </div>

                        <div class="medicine-guidance-grid">
                            <section class="medicine-guidance medicine-dosage">
                                <h2>Dosis &amp; Aturan Pakai</h2>
                                <p>{{ $medicine['dosage'] }}</p>
                            </section>
                            <section class="medicine-guidance medicine-warning">
                                <h2>Perhatian Kefarmasian</h2>
                                <p>{{ $medicine['pharmacist_warning'] }}</p>
                            </section>
                        </div>
                    </article>

                    <aside class="medicine-detail-card medicine-purchase-card" aria-label="Informasi pemesanan">
                        <div class="medicine-price-panel">
                            <div>
                                <p>Harga per {{ strtolower($medicine['unit']) }}</p>
                                <strong>Rp {{ number_format($medicine['price'], 0, ',', '.') }}</strong>
                            </div>
                            <span>{{ $medicine['unit_note'] }}</span>
                        </div>

                        <div class="medicine-quantity-row">
                            <label>Jumlah Pesanan</label>
                            <div class="medicine-quantity-stepper" aria-label="Jumlah pesanan {{ $qty }}">
                                <a href="{{ route('obat.detail', ['slug' => $medicine['slug'], 'qty' => max(1, $qty - 1)]) }}"
                                    class="{{ $qty <= 1 ? 'stepper-control-disabled' : '' }}"
                                    @if ($qty <= 1) aria-disabled="true" tabindex="-1" @endif
                                    aria-label="Kurangi jumlah">-</a>
                                <span>{{ $qty }}</span>
                                <a href="{{ route('obat.detail', ['slug' => $medicine['slug'], 'qty' => min(max(1, (int) $medicine['stock']), $qty + 1)]) }}"
                                    class="{{ $qty >= $medicine['stock'] ? 'stepper-control-disabled' : '' }}"
                                    @if ($qty >= $medicine['stock']) aria-disabled="true" tabindex="-1" @endif
                                    aria-label="Tambah jumlah">+</a>
                            </div>
                        </div>

                        <div class="medicine-fulfillment-panel {{ $medicine['is_prescription'] ? 'medicine-pickup-panel' : 'medicine-delivery-panel' }}">
                            <img src="{{ asset($medicine['is_prescription'] ? 'images/apotek/detail/pickup.svg' : 'images/apotek/routing.svg') }}" alt="" aria-hidden="true">
                            <div>
                                <h2>{{ $medicine['is_prescription'] ? 'Pengambilan di Apotek (Pick Up)' : 'Pengiriman atau Ambil di Apotek' }}</h2>
                                <p>{{ $fulfillmentDescription }}</p>
                            </div>
                        </div>

                        <div class="medicine-subtotal-row">
                            <span>Subtotal ({{ $qty }} {{ strtolower($medicine['unit']) }})</span>
                            <strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong>
                        </div>

                        <div class="medicine-purchase-actions">
                            @if ($medicine['stock'] > 0)
                                <form method="POST" action="{{ route('keranjang.tambah') }}">
                                    @csrf
                                    <input type="hidden" name="slug" value="{{ $medicine['slug'] }}">
                                    <input type="hidden" name="qty" value="{{ $qty }}">
                                    <button class="medicine-cart-button" type="submit">
                                        <img src="{{ asset('images/apotek/detail/cart.svg') }}" alt="" aria-hidden="true">
                                        <span>Tambah ke Keranjang</span>
                                    </button>
                                </form>
                            @else
                                <button class="medicine-cart-button medicine-cart-disabled" type="button" disabled>Stok Habis</button>
                            @endif
                            <a class="medicine-whatsapp-button" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ asset('images/apotek/detail/message.svg') }}" alt="" aria-hidden="true">
                                <span>Tanya Apoteker via WhatsApp</span>
                            </a>
                        </div>
                    </aside>
                </div>

                <section class="medicine-detail-card medicine-pharmacy-profile" aria-labelledby="pharmacy-profile-heading">
                    <h2 id="pharmacy-profile-heading">{{ $pharmacyProfile['name'] }}</h2>
                    @if ($pharmacyProfile['responsible_pharmacist'])
                        <p>Apoteker Penanggung Jawab: {{ $pharmacyProfile['responsible_pharmacist'] }}</p>
                    @endif
                    <p>Jam Operasional: {{ $pharmacyProfile['operating_hours'] }}</p>
                    <p>Alamat: {{ $pharmacyProfile['address'] }}</p>
                    <a class="medicine-whatsapp-button" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">
                        Konsultasi via WhatsApp {{ $pharmacyProfile['whatsapp_number'] }}
                    </a>
                </section>
            </main>

            @include('components.main-footer')
        </div>
    </body>
</html>
