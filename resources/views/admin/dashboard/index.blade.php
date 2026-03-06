@extends('admin.layouts.app')

@section('content')

<h1>Admin Dashboard</h1>

<div id="dashboard-content">
    Loading...
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/dashboard/dashboard.js') }}"></script>
@endpush
