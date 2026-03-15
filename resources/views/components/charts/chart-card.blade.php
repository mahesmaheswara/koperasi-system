<div class="chart-card" data-chart="{{ $chartId ?? '' }}">

    {{-- Header --}}
    <div class="chart-card-header">

        <div class="chart-card-title">
            {{ $title ?? '' }}
        </div>

        @isset($actions)
            <div class="chart-card-actions">
                {{ $actions }}
            </div>
        @endisset

    </div>


    {{-- Body --}}
    <div class="chart-card-body">

        <canvas id="{{ $chartId }}"></canvas>

    </div>


    {{-- Optional Footer --}}
    @isset($footer)
        <div class="chart-card-footer">
            {{ $footer }}
        </div>
    @endisset

</div>