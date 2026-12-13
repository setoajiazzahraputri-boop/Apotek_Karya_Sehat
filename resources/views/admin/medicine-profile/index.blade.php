@extends('admin.layouts.app')

@section('title', 'Kelola Data Obat & Profil Apotek - Admin Apotek Karya Sehat')

@section('content')
    <main class="admin-workspace medicine-workspace">
        <header class="medicine-page-header">
            <div>
                <h1>Kelola Data Obat &amp; Profil Apotek</h1>
                <p>Perbarui stok, harga jual, kategori resep, serta informasi publik Apotek Karya Sehat.</p>
            </div>
            <button class="medicine-primary-button" id="add-medicine" type="button">
                <img src="{{ asset('images/apotek/admin/add.svg') }}" alt="" aria-hidden="true">
                <span>+ Tambah Obat Baru</span>
            </button>
        </header>

        @include('admin.medicine-profile.partials.inventory')
        @include('admin.medicine-profile.partials.pharmacy-profile')
        @include('admin.medicine-profile.partials.medicine-dialog')
    </main>
@endsection
