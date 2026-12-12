<header class="main-navigation">
    <nav class="navigation-container" aria-label="Navigasi utama">
        <a class="brand-link" href="{{ route('home') }}" aria-label="Beranda Apotek Karya Sehat">
            <span class="brand-mark">
                <img src="{{ asset('images/apotek/logo.png') }}" alt="Logo Apotek Karya Sehat">
            </span>
            <span class="brand-copy">
                <span class="brand-name">Apotek Karya Sehat</span>
                <span class="brand-tagline">We Serve With Love</span>
            </span>
        </a>

        <div class="navigation-links">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('home') }}#daftar-obat">Daftar Obat</a>
            <a href="{{ route('home') }}#informasi-apotek">Informasi Apotek</a>
            @auth
                <a href="{{ route('home') }}#pesanan-saya">Pesanan Saya</a>
            @endauth
        </div>

        @auth
            <form method="POST" action="{{ route('logout') }}" class="navigation-action">
                @csrf
                <button type="submit" style="all: unset; cursor: pointer;">Keluar</button>
            </form>
        @else
            <a class="navigation-action" href="{{ route('login') }}">Masuk / Daftar</a>
        @endauth
    </nav>
</header>
