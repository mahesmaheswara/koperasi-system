@php
    $id = $id ?? 'defaultChart';
    $title = $title ?? 'Chart';
    $dropdown = $dropdown ?? false;
@endphp

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between">
        <h5>{{ $title }}</h5>

        @if($dropdown)
            <select onchange="changeChartType(this.value, '{{ $id }}')">
                <option value="loan-status">Loan Status</option>
                <option value="income-distribution">Income Distribution</option>
            </select>
        @endif
    </div>

    <div class="card-body" style="height:300px;">
        <canvas id="{{ $id }}"></canvas>
    </div>
</div>