@extends('layouts.auth')

@section('title', 'Masuk - Apotek Karya Sehat')

@section('content')
    <section class="auth-area" aria-label="Area autentikasi">
        @include('components.auth-brand-panel')

        <article class="auth-card login-card">
            <header class="auth-card-header">
                <h2>Masuk ke Akun</h2>
                <p>Selamat datang kembali! Masuk untuk mengakses pesanan dan resep Anda.</p>
            </header>

            <form class="registration-form login-form" method="POST" action="{{ route('login.store') }}">
                @csrf

                <div class="form-fields login-fields">
                    <div class="form-field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="customer@gmail.com" autocomplete="email" required>
                        @error('email')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-field">
                        <div class="login-password-label">
                            <label for="password">Kata sandi</label>
                            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                        </div>
                        <div class="password-field">
                            <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                            <img class="password-icon" src="{{ asset('images/apotek/eye.svg') }}" alt="" aria-hidden="true">
                        </div>
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="auth-actions">
                    <button class="submit-button" type="submit">Masuk</button>
                    <div class="action-divider" aria-hidden="true"></div>
                    <p class="auth-action-link">
                        <span>Belum punya akun?</span>
                        <a href="{{ route('register') }}">Daftar sekarang</a>
                    </p>
                </div>
            </form>
        </article>
    </section>
@endsection
