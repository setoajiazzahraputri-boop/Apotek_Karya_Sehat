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
            <a href="{{ route('home') }}#pesanan-saya">Pesanan Saya</a>
        </div>

        @auth
            <form method="POST" action="{{ route('logout') }}" class="navigation-action">
                @csrf
                <button type="submit" aria-label="Keluar dari akun {{ auth()->user()->name }}">{{ auth()->user()->name }}</button>
            </form>
        @else
            <a class="navigation-action" href="{{ route('login') }}">Masuk / Daftar</a>
        @endauth
    </nav>
</header>
