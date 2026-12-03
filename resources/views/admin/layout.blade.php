{{-- AdminDashboard.jsx shell: AdminSidebar plus the top bar. Sections extend this view. --}}
@use(App\ViewModels\AdminWorkspace)
@php
    $sidebar = [
        [route('admin.overview'), 'BarChart3', 'Tổng quan', $section === 'overview'],
        [route('admin.brokers'), 'IdCard', 'Quản lý môi giới', $section === 'brokers'],
        [route('admin.properties'), 'Building', 'Quản lý tin đăng', $section === 'properties'],
        [route('admin.viewings'), 'Calendar', 'Giao dịch', $section === 'viewings'],
        [route('admin.reports'), 'BarChart3', 'Báo cáo & Thống kê', $section === 'reports'],
        [route('admin.audit'), 'ScrollText', 'Nhật ký', $section === 'audit'],
    ];
@endphp
@extends('layouts.dashboard', [
    'sidebarItems' => $sidebar,
    'pageTitle' => AdminWorkspace::TITLES[$section],
    'pageSubtitle' => AdminWorkspace::subtitle($section, $monthLabel),
])

@section('page_title', 'Quản trị — '.config('app.name'))
@section('description', 'Trang quản trị Công Tín Land.')

@section('topbar')
    <form class="dashboard-topbar-search" method="GET" action="{{ route('admin.properties') }}" data-quick-search>
        <x-icon name="Search" :size="16" class="icon-muted" />
        <input class="dashboard-topbar-search-input" type="search" name="q"
               placeholder="Tìm kiếm toàn hệ thống..." aria-label="Tìm kiếm toàn hệ thống">
    </form>
    <div class="dashboard-topbar-actions admin-topbar-actions">
        <x-dashboard.notification-bell :notifications="$workspace->notifications()" />
        <div class="dashboard-user-chip">
            <span class="dashboard-user-avatar">{{ $workspace->initials() }}</span>
            <span class="dashboard-user-name">Admin</span>
        </div>
    </div>
@endsection
