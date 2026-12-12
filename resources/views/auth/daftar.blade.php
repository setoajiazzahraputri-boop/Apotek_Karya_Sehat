@extends('layouts.auth')

@section('title', 'Daftar Akun - Apotek Karya Sehat')

@section('content')
    <section class="auth-area" aria-label="Area autentikasi">
        @include('components.auth-brand-panel')

        <article class="auth-card">
            <header class="auth-card-header">
                <h2>Buat Akun</h2>
                <p>Daftar untuk mulai menggunakan layanan Apotek Karya Sehat.</p>
            </header>

            <form class="registration-form" method="POST" action="{{ route('register.store') }}">
                @csrf

                <div class="form-fields">
                    <div class="form-field">
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Masukkan nama lengkap Anda" autocomplete="name" required>
                        @error('name')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="customer@gmail.com" autocomplete="email" required>
                        @error('email')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-field password-field">
                        <label for="password">Kata sandi</label>
                        <input id="password" name="password" type="password" placeholder="Buat kata sandi" autocomplete="new-password" required>
                        <img class="password-icon" src="{{ asset('images/apotek/eye.svg') }}" alt="" aria-hidden="true">
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @else
                            <p class="password-help">Gunakan minimal 8 karakter.</p>
                        @enderror
                    </div>
                </div>

                <div class="auth-actions">
                    <button class="submit-button" type="submit">Daftar</button>
                    <div class="action-divider" aria-hidden="true"></div>
                    <p class="auth-action-link">
                        <span>Sudah punya akun?</span>
                        <a href="{{ route('login') }}">Masuk</a>
                    </p>
                </div>
            </form>
        </article>
    </section>
@endsection
