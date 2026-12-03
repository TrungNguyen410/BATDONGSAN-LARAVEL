{{--
    DataTable.jsx. The search box and the $toolbar filters share one GET form; headers sort and the
    pager pages through links. The page supplies the <tr> rows of $table->visible in the slot.
    $keep: the page's other filters (kept by sort and pager links)
--}}
@props([
    'table', 'keep' => [], 'searchPlaceholder' => 'Tìm kiếm...',
    'emptyTitle' => 'Không có dữ liệu', 'emptyDescription' => 'Thử đổi từ khóa hoặc bộ lọc.',
])
@php
    $url = request()->url();
    $exportQuery = array_merge(request()->except(['page', 'export']), ['export' => 'csv']);
@endphp
<div>
    <form class="data-table-toolbar" method="GET" action="{{ $url }}">
        @if ($table->sortKey)
            <input type="hidden" name="sort" value="{{ $table->sortKey }}">
            <input type="hidden" name="dir" value="{{ $table->sortDir }}">
        @endif
        <input class="input data-table-search" name="q" placeholder="{{ $searchPlaceholder }}" value="{{ $table->query }}" data-autosubmit>
        {{ $toolbar ?? '' }}
        <a class="btn btn-ghost btn-sm" href="{{ $url.'?'.http_build_query($exportQuery) }}">
            Xuất CSV
        </a>
    </form>

    @if (count($table->filtered) === 0)
        <x-dashboard.state-block :title="$emptyTitle" :description="$emptyDescription" />
    @else
        <div class="dashboard-table-wrap">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        @foreach ($table->columns as $column)
                            <th>
                                @if (($column['sortable'] ?? true) === false)
                                    {{ $column['label'] }}
                                @else
                                    <a class="data-table-sort-btn" href="{{ $url.'?'.http_build_query($table->sortQuery($column['key'], $keep)) }}">
                                        {{ $column['label'] }}
                                        {{-- React asked for ChevronUp, which its icon map lacks, so only the descending arrow ever showed. --}}
                                        @if ($table->sortKey === $column['key'] && $table->sortDir === 'desc')
                                            <x-icon name="ChevronDown" :size="13" />
                                        @endif
                                    </a>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    {{ $slot }}
                </tbody>
            </table>
        </div>
        @if ($table->pageCount > 1)
            <div class="data-table-pager">
                @if ($table->currentPage === 0)
                    <button class="btn btn-ghost btn-sm" type="button" disabled>Trang trước</button>
                @else
                    <a class="btn btn-ghost btn-sm" href="{{ $url.'?'.http_build_query($table->pageQuery($table->currentPage, $keep)) }}">Trang trước</a>
                @endif
                <span>Trang {{ $table->currentPage + 1 }}/{{ $table->pageCount }}</span>
                @if ($table->currentPage >= $table->pageCount - 1)
                    <button class="btn btn-ghost btn-sm" type="button" disabled>Trang sau</button>
                @else
                    <a class="btn btn-ghost btn-sm" href="{{ $url.'?'.http_build_query($table->pageQuery($table->currentPage + 2, $keep)) }}">Trang sau</a>
                @endif
            </div>
        @endif
    @endif
</div>
