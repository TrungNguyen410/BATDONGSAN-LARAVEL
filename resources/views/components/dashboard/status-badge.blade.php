{{-- StatusBadge (DashboardWidgets.jsx): a tone mapped onto the shared .badge-* classes. --}}
@props(['tone' => 'muted'])
@php
    $class = [
        'success' => 'badge badge-success',
        'warning' => 'badge badge-warning',
        'danger' => 'badge badge-error',
        'error' => 'badge badge-error',
        'info' => 'badge badge-brand',
        'muted' => 'badge badge-neutral',
        'neutral' => 'badge badge-neutral',
    ][$tone] ?? 'badge badge-neutral';
@endphp
<span class="{{ $class }}">{{ $slot }}</span>
