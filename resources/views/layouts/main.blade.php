{{-- Port of layouts/MainLayout.jsx: header, footer and mobile navigation around the public pages. --}}
@extends('layouts.base')

@php
    $user = auth()->user();
    $isBroker = $user?->isBroker() ?? false;
    $isAdmin = $user?->isAdmin() ?? false;
    $search = fn (array $params = []) => route('properties.search', $params);

    $navCategories = [
        ['title' => 'Trọ', 'icon' => 'Home', 'caption' => 'Giá trọ, khu vực', 'links' => [
            ['label' => 'Xem phòng trọ', 'href' => $search(['category' => 'tro', 'transaction' => 'rent'])],
        ]],
        ['title' => 'Nhà', 'icon' => 'Building2', 'caption' => 'Thuê nhà, mua nhà', 'links' => [
            ['label' => 'Thuê nhà', 'href' => $search(['category' => 'nha', 'transaction' => 'rent'])],
            ['label' => 'Mua nhà', 'href' => $search(['category' => 'nha', 'transaction' => 'sale'])],
        ]],
        ['title' => 'Đất', 'icon' => 'Mountain', 'caption' => 'Thuê đất, mua đất', 'links' => [
            ['label' => 'Thuê đất', 'href' => $search(['category' => 'dat', 'transaction' => 'rent'])],
            ['label' => 'Mua đất', 'href' => $search(['category' => 'dat', 'transaction' => 'sale'])],
        ]],
    ];

    $footerCols = [
        ['title' => 'Danh mục', 'links' => [
            ['Phòng trọ', $search(['category' => 'tro', 'transaction' => 'rent'])],
            ['Nhà cho thuê', $search(['category' => 'nha', 'transaction' => 'rent'])],
            ['Nhà đất bán', $search(['category' => 'nha', 'transaction' => 'sale'])],
            ['Đất Trà Vinh', $search(['category' => 'dat', 'transaction' => 'sale'])],
        ]],
        ['title' => 'Công cụ', 'links' => [
            ['Tìm kiếm', $search()],
            ['Môi giới', route('brokers.index')],
            ['Đăng nhập', route('login')],
        ]],
        ['title' => 'Hỗ trợ', 'links' => [
            ['Điều khoản sử dụng', route('home')],
            ['Chính sách bảo mật', route('home')],
            ['Liên hệ quảng cáo', route('home')],
            ['Góp ý dịch vụ', route('home')],
        ]],
    ];

    // TODO (as in React): replace with the real Facebook/TikTok/YouTube pages of Công Tín Land.
    $footerSocials = [['Facebook', 'Facebook'], ['TikTok', 'TikTok'], ['YouTube', 'Youtube']];

    $brokerPostUrl = url('/broker/properties');
    $mobileAccount = $isBroker
        ? ['href' => $brokerPostUrl, 'icon' => 'Plus', 'label' => 'Đăng tin']
        : ['href' => $isAdmin ? route('admin.overview') : route('login'), 'icon' => 'User', 'label' => 'Tài khoản'];
    $mobileNav = [
        ['href' => route('home'), 'icon' => 'Home', 'label' => 'Trang chủ'],
        ['href' => $search(), 'icon' => 'Search', 'label' => 'Tìm kiếm'],
        ['href' => route('brokers.index'), 'icon' => 'IdCard', 'label' => 'Môi giới'],
        $mobileAccount,
    ];
@endphp

@section('body')
<div class="layout-root">
    <header class="navbar">
        <div class="navbar-inner">
            <a href="{{ route('home') }}" aria-label="{{ config('app.name') }}" class="navbar-logo">
                @include('partials.brand-logo')
            </a>

            <nav class="navbar-nav" aria-label="Điều hướng chính">
                <div class="navbar-dropdown">
                    <button class="navbar-link" type="button">
                        <x-icon name="SlidersHorizontal" size="16" />
                        Danh mục
                        <x-icon name="ChevronDown" size="14" />
                    </button>
                    <div class="navbar-dropdown-panel">
                        @foreach ($navCategories as $cat)
                            <div class="navbar-dropdown-col">
                                <div class="navbar-dropdown-cat-header">
                                    <span class="navbar-dropdown-cat-icon"><x-icon :name="$cat['icon']" size="18" /></span>
                                    <div>
                                        <p class="navbar-dropdown-cat-name">{{ $cat['title'] }}</p>
                                        <p class="navbar-dropdown-cat-caption">{{ $cat['caption'] }}</p>
                                    </div>
                                </div>
                                @foreach ($cat['links'] as $link)
                                    <a href="{{ $link['href'] }}" class="navbar-dropdown-link">
                                        {{ $link['label'] }}
                                        <x-icon name="ChevronRight" size="13" />
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <a class="navbar-link" href="{{ route('brokers.index') }}">
                    <x-icon name="IdCard" size="16" /> Môi giới
                </a>
            </nav>

            <div class="navbar-actions">
                <button type="button" class="theme-toggle-btn" data-theme-toggle aria-label="Chuyển sang giao diện tối">
                    <span data-theme-icon="light"><x-icon name="Moon" size="17" /></span>
                    <span data-theme-icon="dark" hidden><x-icon name="Sun" size="17" /></span>
                </button>
                @guest
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">
                        <x-icon name="User" size="15" /> Đăng nhập
                    </a>
                @endguest
                @if ($isAdmin)
                    <a href="{{ route('admin.overview') }}" class="btn btn-ghost btn-sm navbar-desktop-only">
                        <x-icon name="ShieldCheck" size="15" /> Admin
                    </a>
                @endif
                @if ($isBroker)
                    <a href="{{ route('broker.dashboard') }}" class="btn btn-ghost btn-sm navbar-desktop-only">
                        <x-icon name="LayoutDashboard" size="15" /> Bảng điều khiển
                    </a>
                    <a href="{{ $brokerPostUrl }}" class="btn btn-primary btn-sm navbar-desktop-only">
                        <x-icon name="Plus" size="15" /> Đăng tin
                    </a>
                @endif
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Đăng xuất</button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main class="layout-main">@yield('content')</main>

    <footer class="footer">
        <div class="container">
            <div class="footer-top">
                <a href="{{ route('home') }}" aria-label="{{ config('app.name') }}" class="footer-logo-link">
                    @include('partials.brand-logo')
                </a>
            </div>

            <div class="footer-grid">
                @foreach ($footerCols as $col)
                    <div>
                        <p class="footer-col-title">{{ $col['title'] }}</p>
                        <ul class="footer-link-list">
                            @foreach ($col['links'] as [$label, $href])
                                <li><a class="footer-link" href="{{ $href }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <div>
                    <p class="footer-col-title">Công Tín Land</p>
                    <p class="footer-about-text">
                        Cổng thông tin bất động sản Trà Vinh, kết nối khách hàng với môi giới chuyên nghiệp.
                    </p>
                    <div class="footer-social-icons">
                        @foreach ($footerSocials as [$label, $icon])
                            <a href="{{ route('home') }}" aria-label="{{ $label }}" class="footer-social-icon">
                                <x-icon :name="$icon" size="16" />
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="footer-copyright">{{ config('app.name') }} © 2025. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <nav class="mobile-nav" aria-label="Điều hướng mobile">
        @foreach ($mobileNav as $item)
            <a href="{{ $item['href'] }}" class="mobile-nav-item">
                <x-icon :name="$item['icon']" size="20" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
</div>
@endsection
