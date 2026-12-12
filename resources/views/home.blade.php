<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8faf8">
        <title>Apotek Karya Sehat — We Serve With Love Sejak 1999</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    </head>
    <body class="landing-page">
        <div class="site-shell">
            @include('components.main-navigation')

            <main>
                <section class="hero-section" aria-labelledby="hero-title">
                    <div class="content-container hero-grid">
                        <div class="hero-copy">
                            <p class="eyebrow hero-eyebrow">“We Serve With Love” — Melayani Sejak 1999</p>
                            <h1 id="hero-title">Pelayanan Kefarmasian Modern &amp; Terpercaya untuk Keluarga Anda</h1>
                            <p class="hero-description">Temukan obat bebas, vitamin, hingga penebusan resep dokter secara cepat, aman, dan didampingi langsung oleh Apoteker Penanggung Jawab berlisensi.</p>

                            <form class="medicine-search" action="{{ route('home') }}#katalog" method="GET" role="search">
                                @if ($category)
                                    <input type="hidden" name="kategori" value="{{ $category }}">
                                @endif
                                <label class="visually-hidden" for="medicine-query">Cari nama obat, vitamin, atau kategori</label>
                                <img src="{{ asset('images/apotek/search.svg') }}" alt="" aria-hidden="true">
                                <input id="medicine-query" type="search" name="q" value="{{ $search }}" placeholder="Cari nama obat, vitamin, atau kategori...">
                                <button type="submit">Cari Obat</button>
                            </form>

                            <div class="trust-badges" aria-label="Jaminan layanan">
                                <span><img src="{{ asset('images/apotek/shield-tick.svg') }}" alt="" aria-hidden="true">100% Obat Resmi BPOM</span>
                                <span><img src="{{ asset('images/apotek/clipboard-tick.svg') }}" alt="" aria-hidden="true">Verifikasi Resep oleh APJ</span>
                            </div>
                        </div>

                        <div class="hero-visual">
                            <img class="consultation-photo" src="{{ asset('images/apotek/landing-consultation.png') }}" alt="Apoteker berkonsultasi dengan pelanggan di apotek">
                            <div class="floating-service-card prescription-card">
                                <span class="floating-icon"><img src="{{ asset('images/apotek/document-upload.svg') }}" alt="" aria-hidden="true"></span>
                                <span><strong>Layanan Resep Dokter</strong><small>Unggah Foto &amp; Tebus Praktis</small></span>
                            </div>
                            <div class="floating-service-card pharmacist-card">
                                <span class="floating-icon"><img src="{{ asset('images/apotek/security-user.svg') }}" alt="" aria-hidden="true"></span>
                                <span><strong>Apoteker Berlisensi</strong><small>Siap Konsultasi Setiap Hari</small></span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="information-section content-container" id="informasi-apotek" aria-labelledby="information-title">
                    <div class="section-heading">
                        <h2 id="information-title">Informasi Apotek &amp; Layanan Utama</h2>
                        <p>Akses cepat jadwal buka, lokasi apotek koperasi, dan konsultasi langsung dengan apoteker tanpa perlu masuk akun.</p>
                    </div>

                    <div class="information-grid">
                        <article class="information-card">
                            <div class="info-card-header">
                                <span class="info-icon"><img src="{{ asset('images/apotek/clock.svg') }}" alt="" aria-hidden="true"></span>
                                <span class="status-pill">Buka Sekarang</span>
                            </div>
                            <h3>Jam Operasional</h3>
                            <p>Buka Setiap Hari<br>Senin–Sabtu: 07.00–22.00 WIB<br>Minggu: 07.00–21.00 WIB</p>
                            <a class="card-footer-link" href="#katalog"><img src="{{ asset('images/apotek/document-text.svg') }}" alt="" aria-hidden="true">Layanan Resep &amp; Obat Bebas</a>
                        </article>

                        <article class="information-card">
                            <div class="info-card-header">
                                <span class="info-icon"><img src="{{ asset('images/apotek/car.svg') }}" alt="" aria-hidden="true"></span>
                                <span class="status-pill status-neutral">Parkir Luas</span>
                            </div>
                            <h3>Lokasi Apotek</h3>
                            <p>Jl. Jend. Sudirman No. 07, Berkoh, Kec. Purwokerto Sel., Kabupaten Banyumas, Jawa Tengah 53146</p>
                            <a class="card-footer-link" href="https://maps.google.com/?q=Jl.+Jend.+Sudirman+No.+07,+Berkoh,+Purwokerto,+Banyumas" target="_blank" rel="noopener noreferrer">Lihat Rute di Peta<img src="{{ asset('images/apotek/routing.svg') }}" alt="" aria-hidden="true"></a>
                        </article>

                        <article class="information-card contact-card">
                            <div class="info-card-header">
                                <span class="info-icon info-icon-warm"><img src="{{ asset('images/apotek/call-calling.svg') }}" alt="" aria-hidden="true"></span>
                                <span class="status-pill status-warm">Respon Cepat</span>
                            </div>
                            <h3>Kontak &amp; Konsultasi</h3>
                            <p>WhatsApp / Telegram: +62 811-2607-114</p>
                            <a class="consultation-button" href="https://wa.me/628112607114"><img src="{{ asset('images/apotek/message-text.svg') }}" alt="" aria-hidden="true">Konsultasi Sekarang</a>
                        </article>
                    </div>
                </section>

                <section class="catalog-section" id="katalog" aria-labelledby="catalog-title">
                    <div class="content-container">
                        <div class="catalog-heading">
                            <div class="section-heading">
                                <h2 id="catalog-title">Katalog Obat Pilihan</h2>
                                <p>Ketersediaan stok terpantau langsung oleh apotek kami.</p>
                            </div>
                            <nav class="category-filters" aria-label="Filter kategori obat">
                                @foreach (['Semua' => null] + array_combine($categories, $categories) as $label => $value)
                                    @php($filterQuery = array_filter(['q' => $search, 'kategori' => $value]))
                                    <a class="category-pill {{ $category === $value ? 'is-active' : '' }}" href="{{ route('home', $filterQuery) }}#katalog" @if ($category === $value) aria-current="true" @endif>{{ $label }}</a>
                                @endforeach
                            </nav>
                        </div>

                        @if ($medicines->isNotEmpty())
                            <div class="medicine-grid">
                                @foreach ($medicines as $medicine)
                                    <article class="medicine-card">
                                        <a class="medicine-image-link" href="{{ route('home', ['q' => $medicine['name']]) }}#katalog" aria-label="Lihat detail {{ $medicine['name'] }}">
                                            <img class="medicine-image" src="{{ asset('images/apotek/' . $medicine['image']) }}" alt="{{ $medicine['name'] }}" loading="lazy">
                                        </a>
                                        <div class="medicine-badges">
                                            <span class="status-pill">Tersedia</span>
                                            @if ($medicine['prescription'])
                                                <span class="status-pill status-warm">Wajib Resep</span>
                                            @endif
                                        </div>
                                        <div class="medicine-details">
                                            <h3>{{ $medicine['name'] }}</h3>
                                            <p>{{ $medicine['description'] }}</p>
                                        </div>
                                        <div class="medicine-card-footer">
                                            <strong>Rp {{ number_format($medicine['price'], 0, ',', '.') }}</strong>
                                            <a href="{{ route('home', ['q' => $medicine['name']]) }}#katalog">Lihat Detail</a>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <p class="empty-catalog">Obat yang cocok belum ditemukan. Coba kata kunci atau kategori lain.</p>
                        @endif
                    </div>
                </section>

                <section class="profile-section content-container" aria-labelledby="profile-title">
                    <div class="profile-panel">
                        <div class="profile-copy">
                            <p class="eyebrow">Sejarah &amp; Dedikasi Sejak 1999</p>
                            <h2 id="profile-title">Dikelola Koperasi dengan Pengawasan Penuh Apoteker Penanggung Jawab</h2>
                            <p>Berdiri sejak tahun 1999, Apotek Karya Sehat hadir sebagai apotek koperasi yang mengutamakan kejujuran harga, keaslian obat, dan pendampingan terapi yang hangat bagi setiap keluarga.</p>
                        </div>
                        <blockquote class="profile-quote">
                            <span class="quote-mark" aria-hidden="true">“</span>
                            <p>“Setiap resep yang kami racik bukan sekadar obat, melainkan wujud kepedulian tulus untuk kesembuhan Anda — We Serve With Love.”</p>
                            <footer>
                                <strong>apt. Tanjung, S.Farm.</strong>
                                <span>Apoteker Penanggung Jawab (SIPA 1999/APJ/042)</span>
                            </footer>
                        </blockquote>
                    </div>
                </section>
            </main>

            @include('components.main-footer')
        </div>
    </body>
</html>
