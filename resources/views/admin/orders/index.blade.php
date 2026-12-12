@extends('admin.layouts.app')

@section('title', 'Pesanan & Verifikasi Resep - Admin Apotek Karya Sehat')

@section('content')
    <main class="admin-workspace orders-workspace">
        <header class="orders-page-header">
            <h1>Daftar Pesanan Masuk &amp; Verifikasi Resep</h1>
            <p>Periksa resep dokter sebelum menyetujui penyiapan obat untuk diambil di apotek.</p>
        </header>

        @include('admin.orders.partials.orders-table')
        @include('admin.orders.partials.prescription-review')
    </main>
@endsection
