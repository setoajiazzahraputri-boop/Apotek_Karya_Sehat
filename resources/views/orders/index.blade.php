<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f7faf3">
        <title>Pesanan Saya — Apotek Karya Sehat</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
        <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
    </head>
    <body class="landing-page orders-page">
        <div class="site-shell">
            @include('components.main-navigation')

            <main class="orders-main">
                <div class="orders-container">
                    <header class="orders-introduction">
                        <p>Akun pelanggan</p>
                        <h1>Pesanan Saya</h1>
                        <span>Pantau seluruh pesanan dan status penyiapan obat Anda.</span>
                    </header>

                    @if ($orders->isNotEmpty())
                        <div class="orders-list" aria-label="Daftar pesanan">
                            @foreach ($orders as $order)
                                <article class="order-list-card">
                                    <header class="order-list-header">
                                        <div>
                                            <h2>{{ $order->reference }}</h2>
                                            <p>{{ $order->created_at->translatedFormat('d M Y') }}</p>
                                        </div>
                                        <span class="order-list-status">{{ $order->status }}</span>
                                    </header>

                                    <div class="order-list-divider" aria-hidden="true"></div>

                                    <div class="order-list-details">
                                        <span class="material-symbol" aria-hidden="true">medication</span>
                                        <div>
                                            <strong>{{ $order->title }}</strong>
                                            @if ($order->details)
                                                <span>{{ $order->details }}</span>
                                            @endif
                                        </div>
                                        <b>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</b>
                                    </div>

                                    <a class="order-list-link" href="{{ route('pesanan.show', ['order' => $order]) }}">Lacak pesanan</a>
                                </article>
                            @endforeach
                        </div>

                        <div class="orders-pagination">
                            {{ $orders->links() }}
                        </div>
                    @else
                        <section class="orders-empty" aria-labelledby="empty-orders-title">
                            <span class="material-symbol" aria-hidden="true">receipt_long</span>
                            <h2 id="empty-orders-title">Belum ada pesanan</h2>
                            <p>Pesanan yang Anda buat akan muncul di halaman ini.</p>
                            <a href="{{ route('katalog.index') }}">Lihat daftar obat</a>
                        </section>
                    @endif
                </div>
            </main>

            @include('components.main-footer')
        </div>
    </body>
</html>
