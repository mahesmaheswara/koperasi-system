<div class="data-table">

    {{-- Header --}}
    <div class="data-table-header">

        <div class="data-table-title">
            {{ $title ?? '' }}
        </div>

        @isset($badge)
            <div class="data-table-badge">
                {{ $badge }}
            </div>
        @endisset

        @isset($actions)
            <div class="data-table-actions">
                {{ $actions }}
            </div>
        @endisset

    </div>


    {{-- Table --}}
    <div class="data-table-body">

        <table>

            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>

            <tbody>

                @if(isset($rows) && count($rows) > 0)

                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach

                @else

                    <tr class="data-empty">
                        <td colspan="{{ count($columns) }}">
                            Tidak ada data
                        </td>
                    </tr>

                @endif

            </tbody>

        </table>

    </div>


    {{-- Footer --}}
    <div class="data-table-footer">

        <div class="data-table-info">
            {{ $info ?? '0-0 of 0' }}
        </div>

        <div class="data-table-pagination">

            <button type="button" class="page-prev">
                ‹
            </button>

            <button type="button" class="page-next">
                ›
            </button>

        </div>

    </div>

</div>