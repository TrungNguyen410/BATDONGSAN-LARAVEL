{{-- StateBlock (DashboardWidgets.jsx): empty or error state with an icon. --}}
@props(['icon' => 'FileText', 'title', 'description' => null])
<div class="widget-state-block">
    <span class="widget-state-icon">
        <x-icon :name="$icon" :size="24" :stroke-width="1.75" />
    </span>
    <p class="widget-state-title">{{ $title }}</p>
    @if ($description)
        <p class="widget-state-desc">{{ $description }}</p>
    @endif
</div>
