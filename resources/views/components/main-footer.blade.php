<footer class="main-footer">
    @if (request()->routeIs('home', 'katalog.index', 'obat.detail', 'profile', 'pesanan.index', 'pesanan.show'))
        <div class="footer-content landing-footer-content">
            <div class="footer-column">
                <p class="footer-name">Apotek Karya Sehat</p>
                <p class="footer-tagline">“We Serve With Love” — Sejak 1999</p>
                <p class="footer-description">Apotek koperasi terpercaya dengan layanan tebus resep dokter dan konsultasi apoteker berlisensi.</p>
            </div>
            <div class="footer-column">
                <h2>Navigasi Cepat</h2>
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('katalog.index') }}">Daftar &amp; Pencarian Obat</a>
                <a href="{{ route('home') }}#informasi-apotek">Jam Operasional &amp; Lokasi</a>
                <a href="{{ route('pesanan.index') }}">Pelacakan Pesanan</a>
            </div>
            <div class="footer-column">
                <h2>Hubungi Kami</h2>
                <p>Jl. Jend. Sudirman No. 07, Berkoh, Kec. Purwokerto Sel., Kabupaten Banyumas, Jawa Tengah 53146</p>
                <p>Senin–Sabtu: 07.00–22.00 WIB<br>Minggu: 07.00–21.00 WIB</p>
                <a href="https://wa.me/628112607114">WhatsApp / Telegram: +62 811-2607-114</a>
            </div>
        </div>
    @else
        <div class="footer-content">
            <p class="footer-name">Apotek Karya Sehat</p>
            <p class="footer-tagline">“We Serve With Love” — Sejak 1999</p>
        </div>
    @endif
</footer>
