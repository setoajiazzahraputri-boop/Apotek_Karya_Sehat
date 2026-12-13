@extends('layouts.app')

@section('title', 'Verifikasi Resep - Apotek Karya Sehat')

@section('content')
<main class="auth-page">
    @include('components.main-navigation')

    <div class="auth-area">
        <section class="auth-panel" style="background: var(--green-100);">
            <h1>Resep perlu diunggah ulang</h1>
            <ol class="steps">
                <li><strong>Checkout</strong></li>
                <li><strong>Verifikasi Resep</strong></li>
                <li>Pembayaran</li>
                <li>Pelacakan</li>
            </ol>

            <p>Foto resep tidak terbaca. Silakan unggah ulang resep Anda agar dapat memproses pembayaran.</p>

            <div>
                <img src="{{ asset('storage/' . $photoPath) }}" alt="Resep Tidak Terbaca" style="width:100%; max-height: 250px; object-fit: cover; border-radius:14px;">
            </div>

            <form action="{{ route('resep.kirim-ulang') }}" method="POST" style="margin-top: 20px;">
                @csrf
                <button type="submit" class="submit-button">Unggah Ulang</button>
            </form>
        </section>

        <section class="auth-card">
            <h2>Keranjang Anda</h2>
            {{-- Bisa ulang loop produk keranjang di sini jika perlu --}}

            <div>
                {{-- Contoh data statis, sesuaikan dengan session/cart --}}
                <p>Amoxicillin 500 mg / Strip x 2</p>
                <p>Total Harga: Rp 33.000</p>
            </div>

            <div class="pickup-details">
                <h3>Metode Pengambilan</h3>
                <p>Ambil di Apotek Karya Sehat – Kasir Resep</p>
                <p>Jl. Jend. Sudirman No. 07, Purwokerto Selatan</p>
                <p>Nama: Fairuz Nur Afif Edy Putra</p>
                <p>WhatsApp: 08123456789</p>
                <p>Waktu Ambil: Segera (16.00–18.00 WIB)</p>
            </div>

            <div class="order-summary">
                <p>Subtotal: Rp 33.000</p>
                <p>Biaya Layanan: Rp 2.000</p>
                <p>Biaya Pengambilan: Gratis</p>
                <p><strong>Total: Rp 35.000</strong></p>
            </div>
        </section>
    </div>

    @include('components.main-footer')
</main>
@endsection
