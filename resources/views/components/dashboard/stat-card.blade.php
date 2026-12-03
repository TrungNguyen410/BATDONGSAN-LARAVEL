{{--
    StatCard (DashboardWidgets.jsx). With a series of two or more values it switches to the
    "hero" layout: no icon chip, a two-line trend block and the mini bar chart.
--}}
@props([
    'icon' => 'Building', 'title', 'value', 'meta' => null, 'tone' => 'navy', 'href' => null,
    'trend' => null, 'series' => null, 'trendContext' => null, 'seriesCaption' => null,
])
@php
    $chip = ['navy' => 'kpi-chip-navy', 'orange' => 'kpi-chip-orange', 'green' => 'kpi-chip-green',
        'red' => 'kpi-chip-red', 'muted' => 'kpi-chip-muted'][$tone] ?? 'kpi-chip-navy';
    $hasSeries = is_array($series) && count($series) > 1;
    $tag = $href ? 'a' : 'article';
@endphp
<{{ $tag }} class="{{ $href ? 'stat-card-link' : 'stat-card-article' }}" @if ($href) href="{{ $href }}" @endif>
    @if ($hasSeries)
        <p class="stat-card-label">{{ $title }}</p>
        <p class="stat-card-number stat-card-value">{{ $value }}</p>
        @if ($trend)
            <div class="stat-card-trend-block">
                <span class="stat-card-trend-line {{ $trend['direction'] === 'up' ? 'is-up' : 'is-down' }}">
                    <x-icon :name="$trend['direction'] === 'up' ? 'TrendingUp' : 'TrendingDown'" :size="14" :stroke-width="2.5" />
                    {{ $trend['value'] }}
                </span>
                @if ($trendContext)
                    <span class="stat-card-trend-context">{{ $trendContext }}</span>
                @endif
            </div>
        @endif
        <x-dashboard.mini-bars :series="$series" />
        @if ($seriesCaption)
            <p class="stat-card-series-caption">{{ $seriesCaption }}</p>
        @endif
    @else
        <div class="stat-card-top">
            <span class="kpi-icon-chip {{ $chip }}">
                <x-icon :name="$icon" :size="22" :stroke-width="1.75" />
            </span>
            @if ($trend)
                <span class="kpi-trend {{ $trend['direction'] === 'up' ? 'kpi-trend-up' : 'kpi-trend-down' }}">
                    <x-icon :name="$trend['direction'] === 'up' ? 'TrendingUp' : 'TrendingDown'" :size="12" :stroke-width="2.5" />
                    {{ $trend['value'] }}
                </span>
            @endif
        </div>
        <p class="stat-card-number stat-card-value">{{ $value }}</p>
        <p class="stat-card-label">{{ $title }}</p>
        @if ($meta)
            <p class="stat-card-meta">{{ $meta }}</p>
        @endif
    @endif
</{{ $tag }}>
