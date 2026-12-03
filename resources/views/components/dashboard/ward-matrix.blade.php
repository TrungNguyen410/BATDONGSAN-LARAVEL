{{--
    WardCategoryMatrix (Charts.jsx): ward × category counts, each non-zero cell shaded in one of four
    tiers of the accent colour by its share of the largest cell.
    $rows: list of ['code', 'label', 'counts' => [slug => n], 'total']
--}}
@props(['title', 'subtitle' => null, 'rows' => []])
@php
    $categories = \App\Support\Locations::CATEGORIES;
    $cells = [];
    foreach ($rows as $row) {
        foreach ($categories as $category) {
            $cells[] = $row['counts'][$category['slug']] ?? 0;
        }
    }
    $maxCount = max(1, ...$cells);
    $tier = function (int $count) use ($maxCount) {
        if (! $count) {
            return '';
        }
        $ratio = $count / $maxCount;

        return 'matrix-tier-'.($ratio >= 0.99 ? 90 : ($ratio >= 0.66 ? 70 : ($ratio >= 0.33 ? 45 : 20)));
    };
@endphp
<section class="chart-panel">
    @include('partials.dashboard.chart-header', ['title' => $title, 'subtitle' => $subtitle])
    <table class="ward-category-matrix">
        <thead>
            <tr>
                <th>Phường</th>
                @foreach ($categories as $category)
                    <th>{{ $category['label'] }}</th>
                @endforeach
                <th>Tổng</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="ward-category-matrix-label">{{ $row['label'] }}</td>
                    @foreach ($categories as $category)
                        @php $count = $row['counts'][$category['slug']] ?? 0; @endphp
                        <td @if ($tier($count)) class="{{ $tier($count) }}" @endif>{{ $count }}</td>
                    @endforeach
                    <td class="ward-category-matrix-total">{{ $row['total'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
