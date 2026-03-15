@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('breadcrumb', 'Ringkasan operasional koperasi')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/dashboard.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    {{-- ── 1. SUMMARY CARDS ──────────────────────────────────── --}}
    @include('admin.dashboard.sections.summary-cards')

    {{-- ── 2. INSIGHT PANEL (expand on card click) ───────────── --}}
    @include('admin.dashboard.sections.insight-panel')

    {{-- ── 3. FINANCIAL OVERVIEW ─────────────────────────────── --}}
    @include('admin.dashboard.sections.financial-overview')

    {{-- ── 4. ONLINE REQUESTS ────────────────────────────────── --}}
    @include('admin.dashboard.sections.online-requests')

    {{-- ── 5. OPERATIONAL ALERTS + ANALYTICS ────────────────── --}}
    <div class="bottom-section dashboard-section">

        {{-- Alerts + pinjaman belum terbayar --}}
        @include('admin.dashboard.sections.operational-alerts')

        {{-- Mini charts --}}
        @include('admin.dashboard.sections.analytics')

    </div>

</div>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/dashboard.js') }}"></script>
@endpush