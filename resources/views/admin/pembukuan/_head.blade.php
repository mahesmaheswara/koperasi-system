@php
    $tabs = [
        'index'       => ['Ringkasan',  'admin.pembukuan.index'],
        'jurnal'      => ['Jurnal',     'admin.pembukuan.jurnal'],
        'buku-besar'  => ['Buku Besar', 'admin.pembukuan.buku-besar'],
        'neraca'      => ['Neraca',     'admin.pembukuan.neraca'],
        'laba-rugi'   => ['PHU / Laba Rugi', 'admin.pembukuan.laba-rugi'],
        'neraca-saldo'=> ['Neraca Saldo', 'admin.pembukuan.neraca-saldo'],
        'rekonsiliasi'=> ['Rekonsiliasi', 'admin.pembukuan.rekonsiliasi'],
    ];
@endphp
<div class="pb-tabs no-print">
    @foreach($tabs as $key => [$label, $route])
        <a href="{{ route($route) }}" class="pb-tab {{ ($active ?? '') === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>
@if(session('success'))<div class="pb-flash success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="pb-flash error">{{ session('error') }}</div>@endif
@if($errors->any())<div class="pb-flash error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
