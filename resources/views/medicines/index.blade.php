<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8faf8">
        <title>Daftar &amp; Pencarian Obat — Apotek Karya Sehat</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
        <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
    </head>
    <body class="landing-page catalog-page">
        <div class="site-shell">
            @include('components.main-navigation')

            <main class="catalog-main content-container">
                <section class="catalog-title-search" aria-labelledby="catalog-page-title">
                    <div class="catalog-page-copy">
                        <h1 id="catalog-page-title">Daftar &amp; Pencarian Obat</h1>
                        <p>{{ $subtitle }}</p>
                    </div>

                    <form class="catalog-search" action="{{ route('katalog.index') }}" method="GET" role="search">
                        @if ($category !== 'semua')
                            <input type="hidden" name="kategori" value="{{ $category }}">
                        @endif
                        @if ($type !== 'semua')
                            <input type="hidden" name="jenis" value="{{ $type }}">
                        @endif
                        @if ($onlyAvailable)
                            <input type="hidden" name="tersedia" value="1">
                        @endif
                        <label class="visually-hidden" for="catalog-search-input">Ketik nama obat (misal: Paracetamol)</label>
                        <img src="{{ asset('images/apotek/search.svg') }}" alt="" aria-hidden="true">
                        <input id="catalog-search-input" type="search" name="search" value="{{ $search }}" placeholder="Ketik nama obat (misal: Paracetamol)...">
                    </form>
                </section>

                <div class="catalog-layout" id="medicine-results">
                    <aside class="catalog-sidebar" aria-labelledby="filter-title">
                        <form method="GET" action="{{ route('katalog.index') }}">
                            @if ($search !== '')
                                <input type="hidden" name="search" value="{{ $search }}">
                            @endif

                            <div class="filter-header">
                                <h2 id="filter-title">Filter Obat</h2>
                                <a href="{{ route('katalog.index') }}">Reset</a>
                            </div>

                            <fieldset class="filter-group">
                                <legend>Kategori Obat</legend>
                                <label class="filter-option">
                                    <input type="radio" name="kategori" value="semua" @checked($category === 'semua')>
                                    <span>Semua Kategori</span>
                                </label>
                                @foreach ($categories as $slug => $label)
                                    @if ($slug !== 'semua')
                                        <label class="filter-option">
                                            <input type="radio" name="kategori" value="{{ $slug }}" @checked($category === $slug)>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </fieldset>

                            <fieldset class="filter-group">
                                <legend>Jenis Obat</legend>
                                <label class="filter-option">
                                    <input type="radio" name="jenis" value="semua" @checked($type === 'semua')>
                                    <span>Semua Jenis</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="jenis" value="bebas" @checked($type === 'bebas')>
                                    <span>Obat Bebas</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="jenis" value="resep" @checked($type === 'resep')>
                                    <span>Wajib Resep Dokter</span>
                                </label>
                            </fieldset>

                            <fieldset class="filter-group filter-stock">
                                <legend>Status Stok</legend>
                                <label class="filter-option">
                                    <input type="checkbox" name="tersedia" value="1" @checked($onlyAvailable)>
                                    <span>Hanya tampilkan yang tersedia</span>
                                </label>
                            </fieldset>

                            <button class="filter-submit" type="submit">Terapkan Filter</button>
                        </form>
                    </aside>

                    <section class="catalog-results" aria-label="Hasil pencarian obat">
                        <div class="catalog-results-heading">
                            <h2>{{ $categoryTitle }}</h2>
                            <p class="result-count">Menampilkan {{ $medicines->count() }} produk obat</p>
                        </div>

                        @if ($medicines->isNotEmpty())
                            <div class="catalog-medicine-grid {{ $category !== 'semua' ? 'catalog-category-grid' : '' }}">
                                @foreach ($medicines as $medicine)
                                    <div class="catalog-medicine-group">
                                        <h3>{{ $medicine['sub_label'] }}</h3>
                                        <article class="catalog-medicine-card">
                                            <a class="catalog-medicine-image" href="{{ route('obat.detail', ['slug' => $medicine['slug']]) }}" aria-label="Lihat detail {{ $medicine['name'] }}">
                                                <img src="{{ asset($medicine['image']) }}" alt="{{ $medicine['name'] }}" loading="lazy">
                                            </a>
                                            <div class="catalog-medicine-badges">
                                                <span class="stock-badge {{ $medicine['stock'] > 0 ? 'stock-available' : 'stock-empty' }}">
                                                    {{ $medicine['stock'] > 0 ? 'Tersedia' : 'Stok Habis' }}
                                                </span>
                                                <span class="medicine-type-badge {{ $medicine['stock'] > 0 && $medicine['is_prescription'] ? 'medicine-type-prescription' : '' }}">
                                                    {{ $medicine['stock'] > 0 && $medicine['is_prescription'] ? 'Wajib Resep' : 'Obat Bebas' }}
                                                </span>
                                            </div>
                                            <div class="catalog-medicine-copy">
                                                <h2>{{ $medicine['name'] }}</h2>
                                                <p>{{ $medicine['desc'] }}</p>
                                            </div>
                                            <div class="catalog-medicine-footer">
                                                <strong class="{{ $medicine['stock'] > 0 ? '' : 'price-unavailable' }}">Rp {{ number_format($medicine['price'], 0, ',', '.') }}</strong>
                                                @if ($medicine['stock'] > 0)
                                                    <a href="{{ route('obat.detail', ['slug' => $medicine['slug']]) }}">Lihat Detail</a>
                                                @else
                                                    <button class="detail-unavailable" type="button" disabled>Stok Habis</button>
                                                @endif
                                            </div>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="catalog-empty-state">Obat tidak ditemukan. Coba ubah kata kunci atau filter pencarian. <a href="{{ route('katalog.index') }}">Reset filter</a></p>
                        @endif
                    </section>
                </div>
            </main>

            @include('components.main-footer')
        </div>
    </body>
</html>
