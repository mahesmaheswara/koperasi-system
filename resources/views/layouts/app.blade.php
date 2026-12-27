<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Koperasi Tirta Langgeng</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

    {{-- CSS: Base --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    {{-- CSS: Layout --}}
    <link rel="stylesheet" href="{{ asset('css/layout/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout/navbar.css') }}">

    {{-- CSS: Components --}}
    <link rel="stylesheet" href="{{ asset('css/components/cards.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/tables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/charts.css') }}">

    {{-- CSS: elemen bersama (page-header, tombol, tabel, modal, form) --}}
    <link rel="stylesheet" href="{{ asset('css/pages/anggota.css') }}">

    {{-- CSS: Per-page (di-push dari masing-masing view) --}}
    @stack('styles')
</head>
<body>

<div class="app-wrapper">

    {{-- Sidebar --}}
    @include('components.sidebar')

    {{-- Overlay mobile --}}
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    {{-- Main --}}
    <div class="main-content" id="mainContent">

        {{-- Navbar --}}
        @include('components.navbar')

        {{-- Page Content --}}
        <main>
            @yield('content')
        </main>

    </div>

</div>

{{-- Chart.js (sebelum app.js agar tersedia saat dashboard.js jalan) --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

{{-- JS: Base & Components --}}
<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/components/sidebar.js') }}"></script>
<script src="{{ asset('js/components/dropdown.js') }}"></script>

{{-- JS: Per-page --}}
@stack('scripts')

</body>
</html>