@extends('layouts.app')

@section('title', 'Unggah Resep - Apotek Karya Sehat')

@section('content')
<main class="auth-page">
    @include('components.main-navigation')

    <div class="checkout-steps-shell">
        <ol class="cart-steps cart-steps-horizontal">
            <li class="active">Checkout</li>
            <li class="current"><strong>Verifikasi Resep</strong></li>
            <li>Pembayaran</li>
            <li>Pelacakan</li>
        </ol>
    </div>

    <div class="auth-area" style="max-width: 620px; margin: auto;">
        <section class="auth-card">
            <div class="auth-card-header">
                <h2>Unggah Resep Dokter</h2>
                <p>Silakan unggah foto resep dari dokter untuk melanjutkan proses pesanan Anda.</p>
            </div>

            @if ($errors->any())
                <div style="color: #b42318; margin-bottom:12px;">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('resep.store') }}" method="POST" enctype="multipart/form-data" class="registration-form">
                @csrf
                <div class="form-field">
                    <label for="prescription_photo">Pilih file foto resep</label>
                    <input type="file" id="prescription_photo" name="prescription_photo" accept="image/*" required>
                </div>
                <button type="submit" class="submit-button">Unggah Resep</button>
            </form>
        </section>
    </div>

    @include('components.main-footer')
</main>
@endsection
