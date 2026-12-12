@extends('layouts.auth')

@section('title', 'Bantuan Kata Sandi - Apotek Karya Sehat')

@section('content')
    <section class="auth-area password-help-area" aria-label="Bantuan kata sandi">
        <article class="auth-card password-help-card">
            <header class="auth-card-header">
                <h2>Lupa kata sandi?</h2>
                <p>Silakan hubungi Apotek Karya Sehat untuk bantuan mengatur ulang kata sandi akun Anda.</p>
            </header>
            <a class="submit-button password-help-back" href="{{ route('login') }}">Kembali ke Masuk</a>
        </article>
    </section>
@endsection
