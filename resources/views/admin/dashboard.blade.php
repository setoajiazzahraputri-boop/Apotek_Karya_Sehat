@extends('admin.layouts.app')

@section('title', 'Dashboard Admin - Apotek Karya Sehat')

@section('content')
    <main class="admin-workspace">
        @include('admin.components.page-header')

        <section class="admin-summary" aria-label="Ringkasan penjualan">
            @foreach ($summaryCards as $card)
                @include('admin.components.summary-card', ['card' => $card])
            @endforeach
        </section>

        <section class="admin-content-grid">
            @include('admin.components.sales-chart', ['salesTrend' => $salesTrend])
            @include('admin.components.recent-activities', ['activities' => $recentActivities])
        </section>
    </main>
@endsection
