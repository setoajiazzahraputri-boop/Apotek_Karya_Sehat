<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f4d28">
        <title>Notifikasi Pengambilan Obat — Apotek Karya Sehat</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/notification.css') }}">
    </head>
    <body class="notification-page">
        <main class="notification-shell">
            <aside class="notification-sidebar" aria-label="Daftar percakapan">
                <header class="notification-sidebar-header">
                    <div>
                        <span class="notification-header-icon" aria-hidden="true">
                            <img src="{{ asset('images/apotek/notification-chat.svg') }}" alt="">
                        </span>
                        <strong>WhatsApp Desktop</strong>
                    </div>
                    <span aria-hidden="true">•••</span>
                </header>

                <div class="notification-search-wrap">
                    <label class="visually-hidden" for="notification-search">Cari pesan atau nomor pesanan</label>
                    <img src="{{ asset('images/apotek/notification-search.svg') }}" alt="" aria-hidden="true">
                    <input id="notification-search" type="search" placeholder="Cari pesan atau #AKS-2410...">
                </div>

                <div class="conversation-list">
                    <article class="conversation-item is-active" data-conversation-search="apotek karya sehat pesanan {{ $order->reference }} siap diambil kasir resep">
                        <span class="conversation-avatar">
                            <img src="{{ asset('images/apotek/notification-apotek.svg') }}" alt="" aria-hidden="true">
                        </span>
                        <div>
                            <header>
                                <strong>Apotek Karya Sehat <img src="{{ asset('images/apotek/notification-verified.svg') }}" alt="Terverifikasi"></strong>
                                <time datetime="{{ $order->ready_at?->toIso8601String() }}">
                                    {{ ($order->ready_at ?? $order->created_at)->timezone('Asia/Jakarta')->translatedFormat('H:i') }} WIB
                                </time>
                            </header>
                            <p>Pesanan {{ $order->reference }} siap diambil di kasir resep.</p>
                        </div>
                    </article>

                    <article class="conversation-item" data-conversation-search="konsultasi apoteker aturan pakai obat">
                        <span class="conversation-avatar consultation-avatar">
                            <img src="{{ asset('images/apotek/notification-consult.svg') }}" alt="" aria-hidden="true">
                        </span>
                        <div>
                            <header>
                                <strong>Konsultasi Apoteker</strong>
                                <time>10 Des</time>
                            </header>
                            <p>Konsultasi tentang aturan pakai obat.</p>
                        </div>
                    </article>
                </div>
            </aside>

            <section class="notification-chat" aria-label="Notifikasi WhatsApp Apotek Karya Sehat">
                <header class="notification-chat-header">
                    <div>
                        <span class="notification-chat-avatar">
                            <img src="{{ asset('images/apotek/notification-apotek.svg') }}" alt="" aria-hidden="true">
                        </span>
                        <div>
                            <h1>Apotek Karya Sehat <img src="{{ asset('images/apotek/notification-verified.svg') }}" alt="Terverifikasi"></h1>
                            <p>+62 811-2607-114 • Akun Bisnis Resmi</p>
                        </div>
                    </div>
                    <a href="{{ route('pesanan.show', ['order' => $order]) }}">Buka Pelacakan Web</a>
                </header>

                <div class="notification-canvas">
                    <div class="notification-messages">
                        <time class="notification-date" datetime="{{ $order->created_at->toDateString() }}">
                            {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}
                        </time>

                        @if ($order->payment_status === 'paid' || $order->payment_status === 'lunas')
                            <article class="notification-card">
                                <header>
                                    <span class="notification-pill">
                                        <img src="{{ asset('images/apotek/notification-payment.svg') }}" alt="" aria-hidden="true">
                                        Pembayaran Lunas
                                    </span>
                                    <strong>{{ $order->reference }}</strong>
                                </header>
                                <div>
                                    <p>
                                        Halo {{ $customer->name }}, pembayaran Anda sebesar
                                        <strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
                                        via {{ strtoupper($order->payment_method ?? 'QRIS') }} sudah kami terima.
                                    </p>
                                    <p>Resep Anda sudah diverifikasi oleh apt. Tanjung. Obat akan disiapkan untuk pengambilan.</p>
                                </div>
                                <footer>
                                    <a href="{{ route('pesanan.show', ['order' => $order]) }}">
                                        <img src="{{ asset('images/apotek/notification-link.svg') }}" alt="" aria-hidden="true">
                                        Lacak Pesanan
                                    </a>
                                    <time datetime="{{ $order->payment_confirmed_at?->toIso8601String() }}">
                                        {{ ($order->payment_confirmed_at ?? $order->created_at)->timezone('Asia/Jakarta')->translatedFormat('H:i') }} WIB
                                    </time>
                                </footer>
                            </article>
                        @endif

                        @if ($order->isReadyForPickup() || $order->currentTrackingStage() === 6)
                            <article class="notification-card">
                                <header>
                                    <span class="notification-pill">
                                        <img src="{{ asset('images/apotek/notification-ready.svg') }}" alt="" aria-hidden="true">
                                        Siap Diambil
                                    </span>
                                    <strong>{{ $order->reference }}</strong>
                                </header>
                                <div>
                                    <p>Pesanan Anda sudah selesai dikemas dan siap diambil di kasir resep Apotek Karya Sehat.</p>
                                    <div class="notification-location">
                                        <strong>Lokasi Pengambilan</strong>
                                        <span>Jl. Jend. Sudirman No. 07, Purwokerto Selatan</span>
                                        <em>Buka hari ini sampai 22.00 WIB</em>
                                    </div>
                                    <p>Tunjukkan nomor pesanan {{ $order->reference }} saat pengambilan. Terima kasih telah mempercayakan kesehatan Anda kepada kami.</p>
                                </div>
                                <footer>
                                    <a href="https://maps.google.com/?q=Jl.+Jend.+Sudirman+No.+07,+Purwokerto+Selatan" target="_blank" rel="noopener noreferrer">
                                        <img src="{{ asset('images/apotek/notification-map.svg') }}" alt="" aria-hidden="true">
                                        Buka Peta Lokasi
                                    </a>
                                    <time datetime="{{ $order->ready_at?->toIso8601String() }}">
                                        {{ ($order->ready_at ?? $order->created_at)->timezone('Asia/Jakarta')->translatedFormat('H:i') }} WIB
                                    </time>
                                </footer>
                            </article>
                        @endif
                    </div>
                </div>

                <footer class="notification-status-footer">
                    <span>Pesan otomatis resmi Apotek Karya Sehat — Hanya notifikasi status pesanan</span>
                    <img src="{{ asset('images/apotek/notification-lock.svg') }}" alt="Akun aman" aria-hidden="true">
                </footer>
            </section>
        </main>

        <script>
            const notificationSearch = document.getElementById('notification-search');
            const conversations = [...document.querySelectorAll('[data-conversation-search]')];

            notificationSearch.addEventListener('input', () => {
                const query = notificationSearch.value.trim().toLowerCase();

                conversations.forEach((conversation) => {
                    conversation.hidden = !conversation.dataset.conversationSearch.includes(query);
                });
            });
        </script>
    </body>
</html>
