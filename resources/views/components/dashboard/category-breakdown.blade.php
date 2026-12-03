{{--
    CategoryBreakdown (Charts.jsx). Each row is a step lighter than the one above; React mixed in
    22% more white per row, so from the sixth row on the colour was invalid and the bar stayed empty.
    $data: list of ['label' => string, 'value' => int]
--}}
@props(['title', 'subtitle' => null, 'data' => [], 'totalLabel' => 'Tổng cộng'])
@php $total = array_sum(array_column($data, 'value')); @endphp
<section class="chart-panel">
    @include('partials.dashboard.chart-header', ['title' => $title, 'subtitle' => $subtitle])
    @if ($total === 0)
        @include('partials.dashboard.chart-empty')
    @else
        <div class="category-breakdown-rows">
            @foreach ($data as $index => $row)
                @php $pct = \App\Support\Dashboard\ChartData::jsRound($row['value'] / $total * 100); @endphp
                <div class="category-breakdown-row">
                    <div class="category-breakdown-row-top">
                        <span class="category-breakdown-label">{{ $row['label'] }}</span>
                        <span class="category-breakdown-value">
                            <b>{{ $row['value'] }}</b> <span class="category-breakdown-pct">· {{ $pct }}%</span>
                        </span>
                    </div>
                    <div class="category-breakdown-track">
                        <div class="category-breakdown-fill w-pct-{{ $pct }} shade-{{ $index }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="category-breakdown-total">
            <span>{{ $totalLabel }}</span>
            <span class="category-breakdown-total-value">{{ $total }}</span>
        </div>
    @endif
</section>
