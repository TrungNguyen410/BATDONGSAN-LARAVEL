{{-- ChartEmptyState (Charts.jsx). --}}
<div class="widget-state-block">
    <span class="widget-state-icon">
        <x-icon name="BarChart3" :size="24" :stroke-width="1.75" />
    </span>
    <p class="widget-state-title">{{ $message ?? 'Chưa có dữ liệu trong khoảng thời gian này.' }}</p>
</div>
