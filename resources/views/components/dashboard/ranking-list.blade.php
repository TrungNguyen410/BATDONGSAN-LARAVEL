{{-- RankingList (Charts.jsx). Bar widths are rounded to whole percents. --}}
@props(['title', 'subtitle' => null, 'data' => [], 'primaryLabel' => 'Chỉ số 1', 'secondaryLabel' => 'Chỉ số 2'])
@php $maxCurrent = max(1, ...array_map(fn ($item) => $item['current'] ?: 0, $data)); @endphp
<section class="chart-panel">
    @include('partials.dashboard.chart-header', ['title' => $title, 'subtitle' => $subtitle])
    <ol class="ranking-list">
        @foreach ($data as $index => $item)
            <li class="ranking-list-row">
                <span class="ranking-list-rank">{{ $index + 1 }}</span>
                <div class="ranking-list-body">
                    <div class="ranking-list-top">
                        <span class="ranking-list-name">{{ $item['label'] }}</span>
                        <span class="ranking-list-stats">
                            {{ $item['current'] ?: 0 }} {{ $primaryLabel }} · {{ $item['previous'] ?: 0 }} {{ $secondaryLabel }}
                        </span>
                    </div>
                    <div class="ranking-list-track">
                        <div class="ranking-list-fill w-pct-{{ min(100, (int) round(max(4, ($item['current'] ?: 0) / $maxCurrent * 100))) }}"></div>
                    </div>
                </div>
            </li>
        @endforeach
    </ol>
</section>
