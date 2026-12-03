{{-- MiniBarSparkline (Charts.jsx): the last two bars use the accent colour. --}}
@props(['series' => [], 'activeCount' => 2])
@if (count($series) >= 2)
    @php $max = max(1, ...$series); @endphp
    <div class="mini-bar-sparkline">
        @foreach ($series as $index => $value)
            <span class="mini-bar-sparkline-bar h-pct-{{ (int) round(max(8, $value / $max * 100)) }} {{ $index >= count($series) - $activeCount ? 'is-active' : '' }}"></span>
        @endforeach
    </div>
@endif
