@extends('admin.layouts.app')

@section('content')

<h1 style="margin-bottom:20px;">Executive Overview</h1>

@include('admin.dashboard.partials.yearfilter')

<div class="kpi-grid">
    @include('admin.dashboard.partials.kpi')
</div>

<div class="dashboard-grid">

    <div class="card">
        @include('admin.dashboard.partials.charts', [
            'id' => 'loanStatusChart',
            'title' => 'Analitik Pinjaman',
            'dropdown' => true
        ])
    </div>

    <div class="card">
        @include('admin.dashboard.partials.assettrend', [
            'id' => 'assetTrendChart',
            'title' => 'Tren Aset Tahunan'
        ])
    </div>

    <div class="card">
        @include('admin.dashboard.partials.top-loans')
    </div>

    <div class="card">
        @include('admin.dashboard.partials.top-members')
    </div>

    <div class="card">
        @include('admin.dashboard.partials.charts', [
            'id' => 'monthlyLoansChart',
            'title' => 'Pertumbuhan Pinjaman Bulanan'
        ])
    </div>

    <div class="card">
        @include('admin.dashboard.partials.charts', [
            'id' => 'monthlySavingsChart',
            'title' => 'Pertumbuhan Simpanan Bulanan'
        ])
    </div>

</div>

@endsection