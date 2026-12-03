{{--
    Shell shared by BrokerDashboard.jsx and admin/AdminDashboard.jsx: sidebar, top bar, title row and
    the notice/error alerts. Pages provide:
      $sidebarItems  list of [href, icon, label, active]
      @section('topbar')          the top bar contents
      @section('title_extra')     optional block on the right of the page title
      @section('dashboard')       the section body
--}}
@extends('layouts.base')

@section('noindex', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/dashboard.js') }}" defer></script>
@endpush

@section('body')
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar">
            <div class="dashboard-sidebar-header">
                <a href="{{ route('home') }}">@include('partials.brand-logo')</a>
            </div>
            <nav class="dashboard-sidebar-nav">
                @foreach ($sidebarItems as [$href, $icon, $label, $active])
                    <a href="{{ $href }}" class="sidebar-item {{ $active ? 'is-active' : '' }}">
                        <x-icon :name="$icon" :size="18" />
                        {{ $label }}
                    </a>
                @endforeach
                <a href="{{ route('home') }}" class="sidebar-item">
                    <x-icon name="Home" :size="18" />
                    Trang chủ
                </a>
            </nav>
            <div class="dashboard-sidebar-footer">
                <div class="dashboard-sidebar-user">
                    <x-icon name="User" :size="16" class="icon-muted" />
                    <span class="dashboard-sidebar-email">{{ auth()->user()->email }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="dashboard-sidebar-logout-form">
                    @csrf
                    <button class="sidebar-item dashboard-sidebar-logout" type="submit">
                        <x-icon name="LogOut" :size="16" />
                        Đăng xuất
                    </button>
                </form>
            </div>
        </aside>
        <div class="dashboard-content">
            <div class="dashboard-topbar">
                @yield('topbar')
            </div>

            <div class="dashboard-main">
                <div class="dashboard-title-row">
                    <div>
                        <h1 class="dashboard-page-title">{{ $pageTitle }}</h1>
                        <p class="dashboard-page-subtitle">{{ $pageSubtitle }}</p>
                    </div>
                    @yield('title_extra')
                </div>

                @include('partials.dashboard.alerts')

                @yield('dashboard')
            </div>
        </div>
    </div>
@endsection
