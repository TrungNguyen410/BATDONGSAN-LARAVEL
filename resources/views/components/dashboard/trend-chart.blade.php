{{--
    TrendLineChart (Charts.jsx), drawn on the server with the same geometry. Hover and focus show the
    tooltip through public/js/dashboard.js, which also applies the chart's ideal width.
    $data: list of ['label' => string, 'current' => int, 'previous' => int]
--}}
@props(['title', 'subtitle' => null, 'data' => [], 'currentLabel' => 'Hiện tại', 'previousLabel' => 'So sánh'])
@php
    $count = count($data);
    $isEmpty = collect($data)->every(fn ($p) => ! $p['current'] && ! $p['previous']);
    $hasPrevious = collect($data)->contains(fn ($p) => (bool) $p['previous']);
    [$left, $top, $bottom, $rightMargin] = [10, 6, 38, 4];
    $viewBoxWidth = $left + $count * 6 + $rightMargin;
    $right = $viewBoxWidth - $rightMargin;
    $fmt = fn (float $n) => rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.');
@endphp
@if ($isEmpty || $count < 2)
    <section class="chart-panel">
        @include('partials.dashboard.chart-header', ['title' => $title, 'subtitle' => $subtitle])
        @include('partials.dashboard.chart-empty', [
            'message' => $isEmpty ? 'Chưa có dữ liệu trong khoảng thời gian này.' : 'Chưa đủ dữ liệu để thể hiện xu hướng.',
        ])
    </section>
@else
    @php
        $axisMax = max(1, ...array_merge(array_column($data, 'current'), array_column($data, 'previous')));
        $columnWidth = ($right - $left) / $count;
        $points = [];
        foreach ($data as $index => $point) {
            $points[] = [
                'point' => $point,
                'x' => $left + $columnWidth * ($index + 0.5),
                'currentY' => $bottom - (($point['current'] ?: 0) / $axisMax) * ($bottom - $top),
                'previousY' => $bottom - (($point['previous'] ?: 0) / $axisMax) * ($bottom - $top),
            ];
        }
        $currentPath = 'M'.implode(' L', array_map(fn ($p) => $fmt($p['x']).','.$fmt($p['currentY']), $points));
        $areaPath = $currentPath.' L'.$fmt(end($points)['x']).','.$bottom.' L'.$fmt($points[0]['x']).','.$bottom.' Z';
        $previousPath = 'M'.implode(' L', array_map(fn ($p) => $fmt($p['x']).','.$fmt($p['previousY']), $points));
        $last = end($points);
        $labelStep = $count > 10 ? (int) ceil($count / 10) : 1;
        $gradientId = 'trend-gradient-'.\Illuminate\Support\Str::random(8);
        $secondary = 'color-mix(in srgb, var(--color-primary), transparent 55%)';
    @endphp
    <section class="chart-panel" data-trend-chart data-trend-width="{{ $viewBoxWidth * 7 }}"
             data-current-label="{{ $currentLabel }}" data-previous-label="{{ $hasPrevious ? $previousLabel : '' }}">
        @include('partials.dashboard.chart-header', ['title' => $title, 'subtitle' => $subtitle])
        <div class="chart-hover-wrap">
            <svg class="trend-line-svg" viewBox="0 0 {{ $viewBoxWidth }} 50" preserveAspectRatio="none" role="img" aria-label="{{ $title }}">
                <defs>
                    <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--color-primary)" stop-opacity="0.18" />
                        <stop offset="100%" stop-color="var(--color-primary)" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <line x1="{{ $left }}" y1="{{ $bottom }}" x2="{{ $right }}" y2="{{ $bottom }}" stroke="var(--color-hairline)" stroke-width="0.3" />
                <path d="{{ $areaPath }}" fill="url(#{{ $gradientId }})" stroke="none" />
                @if ($hasPrevious)
                    <path d="{{ $previousPath }}" fill="none" stroke="{{ $secondary }}" stroke-width="1" />
                @endif
                <path d="{{ $currentPath }}" fill="none" stroke="var(--color-primary)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                <circle cx="{{ $fmt($last['x']) }}" cy="{{ $fmt($last['currentY']) }}" r="1.4" fill="var(--color-canvas)" stroke="var(--color-primary)" stroke-width="1" />
                <circle data-trend-marker display="none" r="1.4" fill="var(--color-canvas)" stroke="var(--color-primary)" stroke-width="1" />
                @foreach ($points as $index => $p)
                    <rect role="img" tabindex="0" class="trend-line-hit"
                          aria-label="{{ $hasPrevious
                              ? $p['point']['label'].': '.$currentLabel.' '.($p['point']['current'] ?: 0).', '.$previousLabel.' '.($p['point']['previous'] ?: 0)
                              : $p['point']['label'].': '.($p['point']['current'] ?: 0) }}"
                          x="{{ $fmt($left + $columnWidth * $index) }}" y="{{ $top }}"
                          width="{{ $fmt($columnWidth) }}" height="{{ $bottom - $top }}" fill="transparent"
                          data-current="{{ $p['point']['current'] ?: 0 }}" data-previous="{{ $p['point']['previous'] ?: 0 }}"
                          data-x="{{ $fmt($p['x']) }}" data-y="{{ $fmt($p['currentY']) }}"
                          data-left-pct="{{ $fmt($p['x'] / $viewBoxWidth * 100) }}"
                          data-top-pct="{{ $fmt(min($p['currentY'], $p['previousY']) / 50 * 100) }}"
                          data-is-last="{{ $index === $count - 1 ? '1' : '0' }}" />
                @endforeach
                @foreach ($points as $index => $p)
                    @if ($index % $labelStep === 0 || $index === $count - 1)
                        <text x="{{ $fmt($p['x']) }}" y="{{ $bottom + 4 }}" text-anchor="middle" font-size="3" fill="var(--color-muted)">{{ $p['point']['label'] }}</text>
                    @endif
                @endforeach
            </svg>
            <div class="chart-tooltip" role="tooltip" data-trend-tooltip hidden></div>
        </div>
        <div class="combo-chart-legend">
            <span class="combo-chart-legend-item">
                <span class="combo-chart-legend-line chart-swatch-primary"></span>
                {{ $currentLabel }}
            </span>
            @if ($hasPrevious)
                <span class="combo-chart-legend-item">
                    <span class="combo-chart-legend-line chart-swatch-secondary"></span>
                    {{ $previousLabel }}
                </span>
            @endif
        </div>
    </section>
@endif
