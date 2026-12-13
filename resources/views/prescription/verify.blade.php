@extends('layouts.app')

@section('title', 'Verifikasi Resep - Apotek Karya Sehat')

@section('content')
<main class="auth-page">
    @include('components.main-navigation')

    <div class="auth-area" style="max-width: 620px; margin: auto;">
        <section class="auth-card">
            <div class="auth-card-header">
                <h1>Resep berhasil diunggah</h1>
                <p>Resep Anda menunggu verifikasi apoteker. Pastikan foto yang diunggah terbaca dengan jelas.</p>
            </div>

            <img src="{{ $photoUrl }}" alt="Foto resep yang diunggah" style="width:100%; max-height: 360px; object-fit: contain; border-radius:14px;">

            <a href="{{ route('cartpembayaran.index') }}" class="submit-button" style="display:block; text-align:center; margin-top:20px;">
                Kembali ke keranjang
            </a>
        </section>
    </div>

    @include('components.main-footer')
</main>
@endsection
