<!DOCTYPE html>
<html>
<head>

<link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">

</head>

<body>

@include('components.sidebar')

<div class="main-content">

    @yield('content')

</div>

<script src="{{ asset('js/sidebar.js') }}"></script>

</body>
</html>