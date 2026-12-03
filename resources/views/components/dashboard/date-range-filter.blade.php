{{--
    DateRangeFilter (components/dashboard/DateRangeFilter.jsx). The preset pills are links that keep
    the page's other filters; "Tùy chọn" shows the two date inputs, which apply as soon as they change.
    $embedded: the filter sits inside another GET form (a DataTable toolbar), so it adds no form of its own.
--}}
@props(['range', 'keep' => [], 'embedded' => false])
<div class="date-range-filter">
    @foreach (\App\Support\Dashboard\DateRange::PRESETS as $id => $label)
        <a class="date-range-pill {{ $range->preset === $id ? 'is-active' : '' }}"
           href="{{ request()->url().'?'.http_build_query($range->queryFor($id, $keep)) }}">{{ $label }}</a>
    @endforeach
    @if ($range->preset === 'custom')
        @if ($embedded)
            <span class="date-range-custom">
                <input type="hidden" name="range" value="custom">
                @include('partials.dashboard.date-range-inputs')
            </span>
        @else
            <form class="date-range-custom" method="GET" action="{{ request()->url() }}">
                @foreach ($keep as $name => $value)
                    @if ($value !== null && $value !== '')
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endif
                @endforeach
                <input type="hidden" name="range" value="custom">
                @include('partials.dashboard.date-range-inputs')
            </form>
        @endif
    @endif
</div>
