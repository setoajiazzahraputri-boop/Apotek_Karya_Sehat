<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8faf8">
    <title>@yield('title', 'Admin - Apotek Karya Sehat')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@1,500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin-page">
    <button class="admin-mobile-menu" type="button" aria-controls="admin-sidebar" aria-expanded="false">
        <span></span><span></span><span></span>
        <span class="visually-hidden">Buka navigasi</span>
    </button>
    <div class="admin-app-shell">
        @include('admin.components.sidebar')
        @yield('content')
    </div>
    <script src="{{ asset('js/admin.js') }}" defer></script>
</body>
</html>
