<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f7faf3">
        <title>Pelacakan Pesanan {{ $order->reference }} — Apotek Karya Sehat</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
        <link rel="stylesheet" href="{{ asset('css/tracking.css') }}">
    </head>
    <body class="landing-page tracking-page">
        <div class="site-shell">
            @include('components.main-navigation')

            <main class="tracking-main">
                <div class="tracking-container">
                    <header class="tracking-header">
                        <div>
                            <h1>Pelacakan Pesanan</h1>
                            @if ($order->isCompleted())
                                <p>Nomor pesanan {{ $order->reference }}, selesai diambil {{ $order->completed_at?->locale('id')->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                            @else
                                <p>Nomor pesanan {{ $order->reference }}, dipesan {{ $order->created_at->locale('id')->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                            @endif
                        </div>
                        <span class="tracking-status">
                            @if ($order->isCompleted())
                                <svg viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <path d="M7 13.1136C6.14909 13.1136 5.35233 12.9534 4.6097 12.6329C3.86707 12.3125 3.22109 11.8776 2.67175 11.3282C2.12241 10.7789 1.68752 10.1329 1.36707 9.3903C1.04662 8.64768 0.886399 7.85091 0.886399 7C0.886399 6.14909 1.04662 5.35233 1.36707 4.6097C1.68752 3.86707 2.12241 3.22109 2.67175 2.67175C3.22109 2.12241 3.86707 1.68752 4.6097 1.36707C5.35233 1.04662 6.14909 0.886399 7 0.886399C7.63194 0.886399 8.22986 0.973264 8.79375 1.147C9.35764 1.32073 9.88327 1.56737 10.3707 1.88694L9.23631 3.03587C8.89984 2.8465 8.54638 2.69855 8.17594 2.59203C7.8055 2.48551 7.41352 2.43225 7 2.43225C5.73435 2.43225 4.65665 2.87577 3.76689 3.76282C2.87713 4.64987 2.43225 5.72893 2.43225 7C2.43225 8.27107 2.87712 9.35013 3.76687 10.2372C4.65661 11.1242 5.7343 11.5677 6.99993 11.5677C8.26555 11.5677 9.34326 11.1242 10.2331 10.2372C11.1229 9.35013 11.5677 8.27107 11.5677 7C11.5677 6.85983 11.5608 6.71966 11.5468 6.57949C11.5329 6.43932 11.512 6.30305 11.4841 6.17066L12.7535 4.90126C12.8714 5.22886 12.9609 5.56743 13.022 5.91697C13.0831 6.26651 13.1136 6.62633 13.1136 6.99643C13.1136 7.84972 12.9534 8.64768 12.6329 9.3903C12.3125 10.1329 11.8776 10.7789 11.3282 11.3282C10.7789 11.8776 10.1329 12.3125 9.3903 12.6329C8.64768 12.9534 7.85091 13.1136 7 13.1136ZM6.1586 9.8482L3.55579 7.24538L4.59502 6.19791L6.1586 7.76149L12.0661 1.83938L13.1136 2.88686L6.1586 9.8482Z" fill="currentColor"/>
                                </svg>
                            @endif
                            {{ $order->displayStatus() }}
                        </span>
                    </header>

                    @if ($order->isCompleted())
                        <section class="completion-banner" aria-labelledby="completion-banner-title">
                            <div class="completion-banner-copy">
                                <span class="completion-banner-icon" aria-hidden="true">
                                    <svg viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M7 13.1136C6.14909 13.1136 5.35233 12.9534 4.6097 12.6329C3.86707 12.3125 3.22109 11.8776 2.67175 11.3282C2.12241 10.7789 1.68752 10.1329 1.36707 9.3903C1.04662 8.64768 0.886399 7.85091 0.886399 7C0.886399 6.14909 1.04662 5.35233 1.36707 4.6097C1.68752 3.86707 2.12241 3.22109 2.67175 2.67175C3.22109 2.12241 3.86707 1.68752 4.6097 1.36707C5.35233 1.04662 6.14909 0.886399 7 0.886399C7.63194 0.886399 8.22986 0.973264 8.79375 1.147C9.35764 1.32073 9.88327 1.56737 10.3707 1.88694L9.23631 3.03587C8.89984 2.8465 8.54638 2.69855 8.17594 2.59203C7.8055 2.48551 7.41352 2.43225 7 2.43225C5.73435 2.43225 4.65665 2.87577 3.76689 3.76282C2.87713 4.64987 2.43225 5.72893 2.43225 7C2.43225 8.27107 2.87712 9.35013 3.76687 10.2372C4.65661 11.1242 5.7343 11.5677 6.99993 11.5677C8.26555 11.5677 9.34326 11.1242 10.2331 10.2372C11.1229 9.35013 11.5677 8.27107 11.5677 7C11.5677 6.85983 11.5608 6.71966 11.5468 6.57949C11.5329 6.43932 11.512 6.30305 11.4841 6.17066L12.7535 4.90126C12.8714 5.22886 12.9609 5.56743 13.022 5.91697C13.0831 6.26651 13.1136 6.62633 13.1136 6.99643C13.1136 7.84972 12.9534 8.64768 12.6329 9.3903C12.3125 10.1329 11.8776 10.7789 11.3282 11.3282C10.7789 11.8776 10.1329 12.3125 9.3903 12.6329C8.64768 12.9534 7.85091 13.1136 7 13.1136ZM6.1586 9.8482L3.55579 7.24538L4.59502 6.19791L6.1586 7.76149L12.0661 1.83938L13.1136 2.88686L6.1586 9.8482Z" fill="currentColor"/>
                                    </svg>
                                </span>
                                <div>
                                    <h2 id="completion-banner-title">Obat Sudah Diterima — Terima Kasih!</h2>
                                    <p>
                                        Pesanan Anda telah diserahkan oleh apt. {{ $order->pharmacist_name ?: 'apoteker' }}
                                        kepada {{ $customer->name }}. Semoga lekas sembuh dan jangan ragu berkonsultasi
                                        jika ada pertanyaan dosis.
                                    </p>
                                </div>
                            </div>
                            <div class="completion-banner-actions">
                                <a class="completion-primary-button" href="{{ route('katalog.index') }}">Pesan Lagi</a>
                                <a class="completion-outline-button" href="{{ route('pesanan.receipt', ['order' => $order]) }}">Unduh Struk (PDF)</a>
                            </div>
                        </section>
                    @elseif ($order->isReadyForPickup())
                        <section class="pickup-banner" aria-labelledby="pickup-banner-title">
                            <div class="pickup-banner-copy">
                                <span class="pickup-banner-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4 10V20H20V10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M3 4H21L22 10C22 11.6569 20.6569 13 19 13C17.3431 13 16 11.6569 16 10C16 11.6569 14.6569 13 13 13C11.3431 13 10 11.6569 10 10C10 11.6569 8.65685 13 7 13C5.34315 13 4 11.6569 4 10C4 11.6569 2.65685 13 1 13C0.447715 13 0 12.5523 0 12V10L3 4Z" transform="translate(1 0)" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M9 20V15H15V20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <div>
                                    <h2 id="pickup-banner-title">
                                        {{ $paymentDueAtCashier ? 'Obat siap diambil. Bayar di kasir.' : 'Obat Anda siap diambil' }}
                                    </h2>
                                    <p>
                                        @if ($paymentDueAtCashier)
                                            Tunjukkan kode pesanan dan bayar Rp {{ number_format((float) $order->total, 0, ',', '.') }} di kasir resep.
                                            @if ($order->pickup_deadline)
                                                Ambil sebelum {{ $order->pickup_deadline->locale('id')->timezone('Asia/Jakarta')->translatedFormat('d M Y \p\u\k\u\l H.i') }} WIB.
                                            @endif
                                        @else
                                            Tunjukkan kode pengambilan di bawah ini ke kasir resep Apotek Karya Sehat.
                                            @if ($order->pickup_deadline)
                                                Batas waktu pengambilan hingga {{ $order->pickup_deadline->locale('id')->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB.
                                            @endif
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="pickup-code-card">
                                <span>Kode Pengambilan</span>
                                <strong>{{ $order->reference }}</strong>
                            </div>
                        </section>
                    @endif

                    <div class="tracking-layout">
                        <section class="tracking-card timeline-card" aria-labelledby="timeline-title">
                            <h2 id="timeline-title">{{ $order->isCompleted() ? 'Riwayat Status Lengkap' : 'Riwayat Status' }}</h2>
                            <ol class="tracking-timeline">
                                @foreach ($trackingStages as $stage)
                                    <li class="timeline-step timeline-step-{{ $stage['state'] }}">
                                        <div class="timeline-marker" aria-hidden="true">
                                            @if ($stage['state'] === 'completed')
                                                <img src="{{ asset('images/apotek/tracking-check.svg') }}" alt="">
                                            @else
                                                {{ $stage['number'] }}
                                            @endif
                                        </div>
                                        <div class="timeline-copy">
                                            <h3>{{ $stage['title'] }}</h3>
                                            @if ($stage['state'] === 'active')
                                                <span class="timeline-active-label">
                                                    {{ $stage['active_label'] ?? 'Sedang berlangsung' }}
                                                </span>
                                            @elseif ($stage['timestamp'])
                                                <time datetime="{{ $stage['timestamp']->toIso8601String() }}">
                                                    {{ $stage['timestamp']->locale('id')->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                                </time>
                                            @endif
                                            <p>{{ $stage['description'] }}</p>
                                            @if ($stage['state'] === 'active' && $stage['number'] === 5)
                                                <a class="tracking-notification-link" href="{{ route('pesanan.notification', ['order' => $order]) }}">Lihat pratinjau notifikasi WhatsApp</a>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </section>

                        <aside class="tracking-sidebar">
                            @if ($order->isCompleted())
                                <section class="tracking-card summary-card" aria-labelledby="summary-title">
                                    <header>
                                        <h2 id="summary-title">Ringkasan Pesanan</h2>
                                        <span>{{ $order->reference }}</span>
                                    </header>
                                    @forelse ($order->items as $item)
                                        <div class="summary-item">
                                            <span class="summary-medication-icon">
                                                <img src="{{ asset('images/apotek/tracking-medication.svg') }}" alt="" aria-hidden="true">
                                            </span>
                                            <div>
                                                <strong>{{ $item->name }}@if ($item->dosage) <br>{{ $item->dosage }} / {{ $item->unit }} @endif</strong>
                                                <span>{{ $item->quantity }} {{ $item->unit }}</span>
                                            </div>
                                            <b>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</b>
                                        </div>
                                    @empty
                                        <div class="summary-item">
                                            <span class="summary-medication-icon">
                                                <img src="{{ asset('images/apotek/tracking-medication.svg') }}" alt="" aria-hidden="true">
                                            </span>
                                            <div><strong>{{ $order->title }}</strong><span>{{ $order->details }}</span></div>
                                            <b>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</b>
                                        </div>
                                    @endforelse
                                    <div class="summary-total">
                                        <span>Total Dibayar</span>
                                        <strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
                                    </div>
                                </section>

                                <section class="tracking-card help-card" aria-labelledby="consultation-title">
                                    <h2 id="consultation-title">Konsultasi Apoteker</h2>
                                    <p>Butuh penjelasan ulang mengenai aturan minum obat atau efek samping?</p>
                                    <a href="https://wa.me/628112607114">WhatsApp / Telegram: +62 811-2607-114</a>
                                </section>
                            @else
                            <section class="tracking-card pickup-card" aria-labelledby="pickup-title">
                                <h2 id="pickup-title">{{ $order->isReadyForPickup() ? 'Detail Pengambilan' : 'Pengambilan Pesanan' }}</h2>
                                <dl class="pickup-list">
                                    @if ($order->isReadyForPickup())
                                        <div><dt>Loket</dt><dd>{{ $order->pickup_counter ?: 'Kasir Resep' }}</dd></div>
                                    @else
                                        <div><dt>Metode</dt><dd>Ambil di apotek</dd></div>
                                    @endif
                                    <div><dt>Penerima</dt><dd>{{ $customer->name }}</dd></div>
                                    @if ($order->isReadyForPickup())
                                        <div>
                                            <dt>Jadwal ambil</dt>
                                            <dd>
                                                @if ($order->pickup_window_start && $order->pickup_window_end)
                                                    {{ $order->pickup_window_start->timezone('Asia/Jakarta')->translatedFormat('H.i') }}
                                                    –
                                                    {{ $order->pickup_window_end->timezone('Asia/Jakarta')->translatedFormat('H.i') }} WIB
                                                @else
                                                    Hubungi kasir resep
                                                @endif
                                            </dd>
                                        </div>
                                    @else
                                        <div><dt>WhatsApp</dt><dd>{{ $customer->phone ?: '-' }}</dd></div>
                                    @endif
                                </dl>
                                <div class="pickup-address">
                                    <img src="{{ asset('images/apotek/tracking-location.svg') }}" alt="" aria-hidden="true">
                                    <span>Jl. Jend. Sudirman No. 07, Purwokerto Selatan.</span>
                                </div>

                                @if ($order->isReadyForPickup())
                                    <a class="pickup-directions-button" href="https://maps.google.com/?q=Jl.+Jend.+Sudirman+No.+07,+Purwokerto+Selatan" target="_blank" rel="noopener noreferrer">
                                        <img src="{{ asset('images/apotek/tracking-directions.svg') }}" alt="" aria-hidden="true">
                                        Buka Petunjuk Arah
                                    </a>
                                @endif
                            </section>

                            <section class="tracking-card summary-card" aria-labelledby="summary-title">
                                <header>
                                    <h2 id="summary-title">Ringkasan Pesanan</h2>
                                    <span>{{ $order->reference }}</span>
                                </header>

                                @forelse ($order->items as $item)
                                    <div class="summary-item">
                                        <span class="summary-medication-icon">
                                            <img src="{{ asset('images/apotek/tracking-medication.svg') }}" alt="" aria-hidden="true">
                                        </span>
                                        <div>
                                            <strong>{{ $item->name }}@if ($item->dosage) <br>{{ $item->dosage }} / {{ $item->unit }} @endif</strong>
                                            <span>{{ $item->quantity }} {{ $item->unit }}</span>
                                        </div>
                                        <b>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</b>
                                    </div>
                                @empty
                                    <div class="summary-item">
                                        <span class="summary-medication-icon">
                                            <img src="{{ asset('images/apotek/tracking-medication.svg') }}" alt="" aria-hidden="true">
                                        </span>
                                        <div>
                                            <strong>{{ $order->title }}</strong>
                                            <span>{{ $order->details }}</span>
                                        </div>
                                        <b>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</b>
                                    </div>
                                @endforelse

                                <div class="summary-total">
                                    <span>{{ $paymentDueAtCashier ? 'Bayar di kasir' : 'Total Dibayar' }}</span>
                                    <strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
                                </div>
                            </section>

                            <section class="tracking-card help-card" aria-labelledby="help-title">
                                <h2 id="help-title">Butuh bantuan?</h2>
                                <p>Sertakan nomor pesanan saat menghubungi Apotek Karya Sehat.</p>
                                <a href="https://wa.me/628112607114">WhatsApp / Telegram: +62 811-2607-114</a>
                            </section>
                            @endif
                        </aside>
                    </div>
                </div>
            </main>

            @include('components.main-footer')
        </div>
    </body>
</html>
