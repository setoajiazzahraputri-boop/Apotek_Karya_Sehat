@extends('admin.layouts.app')

@section('title', 'Serah Terima Pengambilan - Admin Apotek Karya Sehat')

@section('content')
    <main class="admin-workspace handover-workspace">
        <div class="handover-main-layout">
            <section class="handover-queue-section" aria-labelledby="handover-page-heading">
                <header class="handover-page-header">
                    <h1 id="handover-page-heading">Serah Terima Pengambilan</h1>
                    <p>Kelola pesanan yang sudah siap diambil di kasir resep dan konfirmasi penyerahan obat kepada pelanggan.</p>
                </header>

                @include('admin.pickup-handover.partials.metrics')
                @if (session('status'))
                    <p class="handover-feedback is-success" role="status">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p class="handover-feedback is-error" role="alert">{{ session('error') }}</p>
                @endif
                @include('admin.pickup-handover.partials.queue')
            </section>

            @include('admin.pickup-handover.partials.detail')
        </div>
    </main>
@endsection
