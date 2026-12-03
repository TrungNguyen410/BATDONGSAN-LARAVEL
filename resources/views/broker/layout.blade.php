{{-- BrokerDashboard.jsx shell: BrokerSidebar plus the top bar. Sections extend this view. --}}
@use(App\ViewModels\BrokerWorkspace)
@php
    $sidebar = [
        [route('broker.dashboard'), 'LayoutDashboard', 'Tổng quan', $section === 'dashboard'],
        [route('broker.properties'), 'Building', 'Tin đăng của tôi', $section === 'properties'],
        [route('broker.viewings'), 'Calendar', 'Lịch hẹn', $section === 'viewings'],
        [route('broker.settings'), 'Settings', 'Cài đặt', $section === 'settings'],
    ];
@endphp
@extends('layouts.dashboard', [
    'sidebarItems' => $sidebar,
    'pageTitle' => BrokerWorkspace::TITLES[$section],
    'pageSubtitle' => BrokerWorkspace::subtitle($section, $monthLabel),
])

@section('page_title', 'Bảng điều khiển môi giới — '.config('app.name'))
@section('description', 'Bảng điều khiển môi giới Công Tín Land.')

@section('topbar')
    <span class="dashboard-topbar-title">{{ BrokerWorkspace::TITLES[$section] }}</span>
    <form class="dashboard-topbar-search" method="GET" action="{{ route('broker.properties') }}" data-quick-search>
        <x-icon name="Search" :size="16" class="icon-muted" />
        <input class="dashboard-topbar-search-input" type="search" name="q"
               placeholder="Tìm tin đăng, khách hàng, lịch hẹn..." aria-label="Tìm nhanh dashboard môi giới">
    </form>
    <div class="dashboard-topbar-actions">
        <x-dashboard.notification-bell :notifications="$workspace->notifications()" />
        <div class="dashboard-user-chip">
            <span class="dashboard-user-avatar">{{ $workspace->initials() }}</span>
            <span class="dashboard-user-name">{{ $workspace->displayName() }}</span>
        </div>
        @if ($section === 'properties')
            <a class="btn btn-ghost btn-sm" href="{{ route('broker.properties.export') }}">Xuất CSV</a>
            <a class="btn btn-primary btn-sm" href="#listing-form">
                <x-icon name="Plus" :size="16" class="icon-inverse" />
                Đăng tin mới
            </a>
        @endif
    </div>
@endsection
