{{-- ChartPanelHeader (Charts.jsx). --}}
<div class="chart3d-header">
    <div>
        <h2 class="chart-title">{{ $title }}</h2>
        @if (! empty($subtitle))
            <p class="chart3d-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
</div>
