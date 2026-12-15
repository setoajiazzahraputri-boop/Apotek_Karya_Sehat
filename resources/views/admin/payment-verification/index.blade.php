@extends('admin.layouts.app')

@section('title', 'Verifikasi Pembayaran - Admin Apotek Karya Sehat')

@section('content')
    <main class="admin-workspace payment-workspace">
        <div class="payment-main-layout">
            <section class="payment-queue-section" aria-labelledby="payment-page-heading">
                <header class="payment-page-header">
                    <h1 id="payment-page-heading">Verifikasi Pembayaran</h1>
                    <p>Cocokkan bukti transfer bank atau E-Wallet pelanggan dengan mutasi rekening apotek.</p>
                </header>

                @include('admin.payment-verification.partials.metrics')
                @if (session('status'))
                    <p class="payment-feedback is-success" role="status">{{ session('status') }}</p>
                @endif
                @include('admin.payment-verification.partials.queue')
            </section>

            @include('admin.payment-verification.partials.detail')
        </div>
    </main>
@endsection
