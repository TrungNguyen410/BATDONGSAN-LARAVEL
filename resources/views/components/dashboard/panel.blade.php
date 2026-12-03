{{-- DashboardPanel (DashboardWidgets.jsx). --}}
@props(['title' => null, 'count' => null, 'class' => ''])
<section class="widget-panel {{ $class }}">
    @if ($title || isset($action) || $count !== null)
        <div class="widget-panel-header">
            <div>
                @if ($title)
                    <h2 class="widget-panel-title">{{ $title }}</h2>
                @endif
                @if ($count !== null)
                    <p class="widget-panel-count">{{ $count }}</p>
                @endif
            </div>
            {{ $action ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
