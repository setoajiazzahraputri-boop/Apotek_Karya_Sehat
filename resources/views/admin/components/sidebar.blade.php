<aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigasi admin">
    <div>
        <a class="admin-brand" href="{{ route('admin.dashboard') }}" aria-label="Dashboard Apotek Karya Sehat">
            <span class="admin-brand-mark"><img src="{{ asset('images/apotek/logo.png') }}" alt=""></span>
            <span class="admin-brand-copy">
                <strong>Apotek</strong>
                <small>Karya Sehat</small>
            </span>
        </a>

        <nav class="admin-nav" aria-label="Menu utama">
            <a @class(['admin-nav-item', 'is-active' => ($activeAdminNav ?? 'dashboard') === 'dashboard']) href="{{ route('admin.dashboard') }}" @if (($activeAdminNav ?? 'dashboard') === 'dashboard') aria-current="page" @endif>
                <img class="admin-nav-icon" src="{{ asset('images/apotek/admin/chart-2.svg') }}" alt="" aria-hidden="true">
                <span>Ringkasan Penjualan</span>
            </a>
            <a @class(['admin-nav-item', 'is-active' => ($activeAdminNav ?? '') === 'orders', 'orders-nav-active' => ($activeAdminNav ?? '') === 'orders']) href="{{ route('admin.orders') }}" @if (($activeAdminNav ?? '') === 'orders') aria-current="page" @endif>
                <img class="admin-nav-icon" src="{{ asset('images/apotek/admin/document-text.svg') }}" alt="" aria-hidden="true">
                <span>Pesanan &amp; Resep</span><b>{{ $verificationCount ?? 5 }}</b>
            </a>
            <a @class(['admin-nav-item', 'is-active' => ($activeAdminNav ?? '') === 'payment-verification', 'payments-nav-active' => ($activeAdminNav ?? '') === 'payment-verification']) href="{{ route('admin.payment-verification') }}" @if (($activeAdminNav ?? '') === 'payment-verification') aria-current="page" @endif>
                <img class="admin-nav-icon" src="{{ asset('images/apotek/admin/receipt-text.svg') }}" alt="" aria-hidden="true">
                <span>Verifikasi Pembayaran</span>
            </a>
            <a @class(['admin-nav-item', 'is-active' => ($activeAdminNav ?? '') === 'pickup-handover']) href="{{ route('admin.pickup-handover') }}" @if (($activeAdminNav ?? '') === 'pickup-handover') aria-current="page" @endif>
                <img class="admin-nav-icon" src="{{ asset('images/apotek/admin/box.svg') }}" alt="" aria-hidden="true">
                <span>Serah Terima Pengambilan</span>
            </a>
            <a @class(['admin-nav-item', 'is-active' => ($activeAdminNav ?? '') === 'inventory', 'inventory-nav-active' => ($activeAdminNav ?? '') === 'inventory']) href="{{ route('admin.medicine-profile') }}#medicine-inventory" data-medicine-section="medicine-inventory" @if (($activeAdminNav ?? '') === 'inventory') aria-current="page" @endif>
                <img class="admin-nav-icon" src="{{ asset('images/apotek/admin/box.svg') }}" alt="" aria-hidden="true">
                <span>Kelola Data Obat</span>
            </a>
            <a @class(['admin-nav-item', 'is-active' => ($activeAdminNav ?? '') === 'profile', 'inventory-nav-active' => ($activeAdminNav ?? '') === 'profile']) href="{{ route('admin.medicine-profile') }}#pharmacy-profile" data-medicine-section="pharmacy-profile" @if (($activeAdminNav ?? '') === 'profile') aria-current="page" @endif>
                <img class="admin-nav-icon" src="{{ asset('images/apotek/admin/hospital.svg') }}" alt="" aria-hidden="true">
                <span>Informasi Apotek</span>
            </a>
            <a @class(['admin-nav-item', 'is-active' => ($activeAdminNav ?? '') === 'order-reports']) href="{{ route('admin.order-reports') }}" @if (($activeAdminNav ?? '') === 'order-reports') aria-current="page" @endif>
                <img class="admin-nav-icon" src="{{ asset('images/apotek/admin/receipt-text.svg') }}" alt="" aria-hidden="true">
                <span>Laporan Pesanan</span>
            </a>
        </nav>
    </div>

    <div class="admin-profile">
        <span class="admin-avatar">T</span>
        <span><strong>apt. Tanjung</strong><small>APJ • SIPA 042</small></span>
    </div>
</aside>
