<header class="main-navigation">
    <nav class="navigation-container" aria-label="Navigasi utama">
        <a class="brand-link" href="{{ route('home') }}" aria-label="Beranda Apotek Karya Sehat">
            <span class="brand-mark">
                <img src="{{ asset(request()->routeIs('home') ? 'images/apotek/landing-logo.png' : 'images/apotek/logo.png') }}" alt="">
            </span>
            <span class="brand-copy">
                <span class="brand-name">Apotek Karya Sehat</span>
                <span class="brand-tagline">“We Serve With Love”@if (request()->routeIs('home')) — Sejak 1999 @endif</span>
            </span>
        </a>

        <div class="navigation-links">
            <a href="{{ route('home') }}" @class(['navigation-link-active' => request()->routeIs('home')])>Beranda</a>
            <a href="{{ route('katalog.index') }}" @class(['navigation-link-active' => request()->routeIs('katalog.index', 'obat.detail')])>Daftar Obat</a>
            <a href="{{ route('home') }}#informasi-apotek">Informasi Apotek</a>
            <a href="{{ route('pesanan.index') }}" @class(['navigation-link-active' => request()->routeIs('pesanan.index', 'pesanan.show')])>Pesanan Saya</a>
        </div>

        @auth
            <div class="navigation-account">
                @if (in_array(auth()->user()->role, ['customer', 'pelanggan'], true))
                    <a class="navigation-action" href="{{ route('profile') }}" aria-label="Buka profil {{ auth()->user()->name }}">{{ auth()->user()->name }}</a>
                @else
                    <span class="navigation-action">{{ auth()->user()->name }}</span>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="navigation-logout">
                    @csrf
                    <button type="submit" aria-label="Keluar dari akun {{ auth()->user()->name }}">Keluar</button>
                </form>
            </div>
        @else
            <a class="navigation-action" href="{{ route('login') }}">Masuk / Daftar</a>
        @endauth
    </nav>
</header>
