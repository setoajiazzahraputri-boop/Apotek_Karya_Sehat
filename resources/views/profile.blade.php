<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f7faf3">
        <title>Profil Saya — Apotek Karya Sehat</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
        <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
    </head>
    <body class="landing-page profile-page">
        <div class="site-shell">
            @include('components.main-navigation')

            <main class="profile-main">
                <div class="profile-container">
                    <header class="profile-introduction">
                        <p>Akun pelanggan</p>
                        <h1>Profil Saya</h1>
                        <span>Kelola informasi akun dan pantau pesanan Apotek Karya Sehat.</span>
                    </header>

                    @if (session('success'))
                        <p class="profile-alert profile-alert-success" role="status">{{ session('success') }}</p>
                    @endif

                    @if ($errors->any())
                        <div class="profile-alert profile-alert-error" role="alert">
                            <strong>Perubahan belum disimpan.</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="profile-layout">
                        <aside class="profile-sidebar" aria-label="Ringkasan dan navigasi profil">
                            <section class="profile-card profile-summary" aria-labelledby="profile-summary-title">
                                <div class="profile-avatar" aria-hidden="true">
                                    {{ collect(explode(' ', $customer->name))->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('') }}
                                </div>
                                <h2 id="profile-summary-title">{{ $customer->name }}</h2>
                                <p>Pelanggan Apotek Karya Sehat</p>
                                <span class="profile-status">Akun pelanggan</span>
                            </section>

                            <nav class="profile-navigation" aria-label="Navigasi profil">
                                <a class="profile-navigation-link is-active" href="#informasi-pribadi" aria-current="page">
                                    <span class="material-symbol" aria-hidden="true">person</span>
                                    <span>Informasi pribadi</span>
                                </a>
                                <a class="profile-navigation-link" href="#keamanan-akun">
                                    <span class="material-symbol" aria-hidden="true">lock</span>
                                    <span>Keamanan akun</span>
                                </a>
                                <a class="profile-navigation-link" href="#pesanan-terbaru">
                                    <span class="material-symbol" aria-hidden="true">receipt_long</span>
                                    <span>Pesanan Saya</span>
                                </a>
                            </nav>
                        </aside>

                        <div class="profile-content">
                            <section class="profile-detail-card" id="informasi-pribadi" aria-labelledby="personal-info-title">
                                <div class="profile-card-heading">
                                    <h2 id="personal-info-title">Informasi pribadi</h2>
                                    <p>Data kontak yang digunakan untuk pesanan dan notifikasi.</p>
                                </div>

                                <form class="profile-form" method="POST" action="{{ route('profile.update.personal') }}">
                                    @csrf
                                    @method('PUT')

                                    <label for="name">Nama lengkap</label>
                                    <input id="name" name="name" type="text" value="{{ old('name', $customer->name) }}" maxlength="255" autocomplete="name" required>

                                    <label for="email">Email</label>
                                    <input id="email" name="email" type="email" value="{{ old('email', $customer->email) }}" maxlength="255" autocomplete="email" required>

                                    <label for="phone">Nomor WhatsApp</label>
                                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $customer->phone) }}" maxlength="20" autocomplete="tel" placeholder="0813-4567-8890">

                                    <button class="profile-primary-button" type="submit">Simpan informasi</button>
                                </form>
                            </section>

                            <section class="profile-detail-card security-card" id="keamanan-akun" aria-labelledby="security-title">
                                <div class="security-heading">
                                    <span class="material-symbol" aria-hidden="true">lock</span>
                                    <div>
                                        <h2 id="security-title">Keamanan akun</h2>
                                        <p>Kata sandi melindungi akses ke pesanan dan informasi resep.</p>
                                    </div>
                                </div>
                                <form class="profile-form password-form" method="POST" action="{{ route('profile.update.password') }}">
                                    @csrf
                                    @method('PUT')

                                    <label for="current_password">Kata sandi saat ini</label>
                                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>

                                    <label for="password">Kata sandi baru</label>
                                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>

                                    <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>

                                    <button class="profile-outline-button" type="submit">Perbarui kata sandi</button>
                                </form>
                            </section>

                            <section class="profile-detail-card order-card" id="pesanan-terbaru" aria-labelledby="latest-order-title">
                                @if ($latestOrder)
                                    <div class="order-heading">
                                        <div>
                                            <h2 id="latest-order-title">Pesanan terbaru</h2>
                                            <p>{{ $latestOrder->reference }} · {{ $latestOrder->created_at->translatedFormat('d M Y') }}</p>
                                        </div>
                                        <span class="order-status">{{ $latestOrder->status }}</span>
                                    </div>
                                    <div class="order-divider" aria-hidden="true"></div>
                                    <div class="order-item">
                                        <span class="material-symbol" aria-hidden="true">medication</span>
                                        <div>
                                            <strong>{{ $latestOrder->title }}</strong>
                                            <span>{{ $latestOrder->details }}</span>
                                        </div>
                                        <b>Rp {{ number_format($latestOrder->total, 0, ',', '.') }}</b>
                                    </div>
                                    <a class="profile-primary-button" href="{{ route('pesanan.show', ['order' => $latestOrder]) }}">Lacak pesanan</a>
                                @else
                                    <h2 id="latest-order-title">Pesanan terbaru</h2>
                                    <p class="order-note">Belum ada pesanan yang tercatat untuk akun ini.</p>
                                @endif
                            </section>
                        </div>
                    </div>
                </div>
            </main>

            @include('components.main-footer')
        </div>
    </body>
</html>
