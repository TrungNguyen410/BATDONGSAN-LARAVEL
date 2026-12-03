{{-- Port of pages/HomePage.jsx. --}}
@extends('layouts.main')

@section('page_title', 'Công Tín Land — Bất động sản Trà Vinh: nhà, đất, phòng trọ')
@section('description', 'Nền tảng bất động sản Trà Vinh: phòng trọ, nhà bán và đất nền. Pháp lý minh bạch, môi giới xác minh, hình ảnh thực tế.')

@use('App\Support\Locations')

@php
    // Price brackets (VND) sent as minPrice/maxPrice.
    $heroPriceRanges = [
        ['label' => 'Mọi mức giá', 'min' => '', 'max' => ''],
        ['label' => 'Dưới 1 triệu', 'min' => '', 'max' => '1000000'],
        ['label' => '1 - 3 triệu', 'min' => '1000000', 'max' => '3000000'],
        ['label' => '3 - 5 triệu', 'min' => '3000000', 'max' => '5000000'],
        ['label' => 'Dưới 1 tỷ', 'min' => '', 'max' => '1000000000'],
        ['label' => '1 - 3 tỷ', 'min' => '1000000000', 'max' => '3000000000'],
        ['label' => 'Trên 3 tỷ', 'min' => '3000000000', 'max' => ''],
    ];
    // Shown only: the React search bar never sends the area choice.
    $areaRanges = ['Mọi diện tích', 'Dưới 60 m²', '60 - 100 m²', '100 - 200 m²', 'Trên 200 m²'];
    $heroBackground = 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1600&q=80';
    $trustChips = ['Pháp lý đã kiểm tra', 'Môi giới xác minh', 'Hình ảnh thực tế', 'Không phí ẩn'];
    // Descriptions, not counts: there is no live total per category, and none is invented.
    $categoryIcons = [
        'tro' => ['icon' => 'Key', 'blurb' => 'Phòng trọ gần trường, khu dân cư'],
        'nha' => ['icon' => 'Home', 'blurb' => 'Nhà phố, nhà riêng để ở và đầu tư'],
        'dat' => ['icon' => 'Layers', 'blurb' => 'Đất thổ cư, đất nền pháp lý rõ'],
    ];
    $whyUs = [
        ['icon' => 'ShieldCheck', 'title' => 'Pháp lý minh bạch', 'desc' => 'Mọi bất động sản đều được kiểm tra sổ đỏ, quy hoạch và pháp lý trước khi đăng tin.'],
        ['icon' => 'Headphones', 'title' => 'Tư vấn tận tâm', 'desc' => 'Đội ngũ môi giới am hiểu Trà Vinh, đồng hành từ lúc xem nhà đến khi công chứng.'],
        ['icon' => 'Tag', 'title' => 'Giá tốt, rõ ràng', 'desc' => 'Giá niêm yết minh bạch, không phí ẩn, thương lượng trực tiếp với chủ nhà.'],
    ];
@endphp

@section('content')
    {{-- 1. HERO --}}
    <section class="hero">
        <div class="container">
            <div class="hero-inner">
                <div class="hero-bg" aria-hidden="true">
                    <img class="hero-bg-img" src="{{ $heroBackground }}" alt="" width="1600" height="900" loading="eager">
                    <div class="hero-bg-scrim"></div>
                </div>

                <div class="hero-content">
                    <div class="hero-badge"><span class="hero-badge-dot"></span>Bất động sản Trà Vinh</div>
                    <h1 class="hero-headline">Tìm ngôi nhà mơ ước<br>của bạn tại Trà Vinh</h1>
                    <p class="hero-subtitle">
                        Nhà phố, đất nền, căn hộ và biệt thự đã xác minh pháp lý. Kết nối trực tiếp với môi giới địa phương uy tín.
                    </p>
                </div>

                <div class="hero-search-wrap">
                    <form class="search-pill" method="GET" action="{{ route('properties.search') }}" data-clean-query>
                        <div class="search-pill-segment">
                            <span class="search-pill-label">Loại hình</span>
                            <select class="search-pill-select" name="category">
                                <option value="all">Tất cả</option>
                                @foreach (Locations::CATEGORIES as $item)
                                    <option value="{{ $item['slug'] }}">{{ $item['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="search-pill-segment">
                            <span class="search-pill-label">Khu vực</span>
                            <select class="search-pill-select" name="ward">
                                @foreach (Locations::WARDS as $item)
                                    <option value="{{ $item['code'] }}">{{ $item['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="search-pill-segment">
                            <span class="search-pill-label">Khoảng giá</span>
                            <select class="search-pill-select" data-price-select>
                                @foreach ($heroPriceRanges as $range)
                                    <option value="{{ $range['min'] }}-{{ $range['max'] }}">{{ $range['label'] }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="minPrice" value="" data-price-min>
                            <input type="hidden" name="maxPrice" value="" data-price-max>
                        </div>

                        <div class="search-pill-segment">
                            <span class="search-pill-label">Diện tích</span>
                            <select class="search-pill-select">
                                @foreach ($areaRanges as $label)
                                    <option value="{{ $loop->index }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="search-pill-orb-wrap">
                            <button type="submit" class="search-pill-orb" aria-label="Tìm kiếm">
                                <x-icon name="Search" size="19" />
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="hero-trust-chips">
                @foreach ($trustChips as $chip)
                    <span class="hero-trust-chip"><x-icon name="Check" size="16" />{{ $chip }}</span>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 1.5 NEWEST LISTINGS CAROUSEL (PropertyCarousel.jsx: hidden when empty, arrows past 3 cards) --}}
    @if ($newest !== [])
        <section class="section">
            <div class="container" data-carousel>
                <div class="section-header">
                    <div class="section-header-text">
                        <h2 class="text-display-md">Tin đăng mới nhất</h2>
                        <p>Tin mới cập nhật trên toàn hệ thống</p>
                    </div>
                    <div class="carousel-header-actions">
                        @if (count($newest) > 3)
                            <div class="carousel-arrows">
                                <button type="button" class="carousel-arrow-btn" aria-label="Xem tin trước đó" data-carousel-prev>
                                    <x-icon name="ChevronLeft" size="18" />
                                </button>
                                <button type="button" class="carousel-arrow-btn" aria-label="Xem tin tiếp theo" data-carousel-next>
                                    <x-icon name="ChevronRight" size="18" />
                                </button>
                            </div>
                        @endif
                        <a href="{{ route('properties.search') }}" class="section-header-link">
                            Xem tất cả <x-icon name="ArrowRight" size="15" />
                        </a>
                    </div>
                </div>
                <div class="carousel-track" data-carousel-track>
                    @foreach ($newest as $property)
                        <div class="carousel-item">@include('partials.property-card', ['property' => $property])</div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 2. CATEGORIES --}}
    <section class="section">
        <div class="container">
            <div class="section-center">
                @include('partials.section-eyebrow', ['text' => 'Danh mục'])
                <h2 class="text-display-md section-center-title">Khám phá theo loại hình</h2>
                <p class="section-center-subtitle">Chọn đúng loại bất động sản phù hợp với nhu cầu của bạn</p>
            </div>
            <div class="category-grid">
                @foreach (Locations::CATEGORIES as $cat)
                    <a href="{{ route('properties.search', ['category' => $cat['slug']]) }}" class="category-card">
                        <span class="category-card-icon"><x-icon :name="$categoryIcons[$cat['slug']]['icon']" size="24" /></span>
                        <span>
                            <span class="category-card-label">{{ $cat['label'] }}</span>
                            <span class="category-card-count">{{ $categoryIcons[$cat['slug']]['blurb'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. CATEGORY ROWS: a row without listings is not shown. --}}
    @foreach ($rows as $row)
        @continue($row['items'] === [])
        <section class="{{ $loop->index % 2 === 0 ? 'section' : 'section-subtle' }}">
            <div class="container">
                <div class="section-header">
                    <div class="section-header-text">
                        <h2 class="text-display-md">{{ $row['title'] }}</h2>
                        <p>{{ $row['subtitle'] }}</p>
                    </div>
                    <a href="{{ route('properties.search', ['category' => $row['slug']]) }}" class="section-header-link">
                        Xem tất cả <x-icon name="ArrowRight" size="15" />
                    </a>
                </div>
                <div class="pcard-grid">
                    @foreach ($row['items'] as $property)
                        @include('partials.property-card', ['property' => $property])
                    @endforeach
                </div>
            </div>
        </section>
    @endforeach

    {{-- 5. WHY CHOOSE US --}}
    <section class="section-subtle">
        <div class="container">
            <div class="section-center">
                @include('partials.section-eyebrow', ['text' => 'Vì sao chọn chúng tôi'])
                <h2 class="text-display-md section-center-title">Uy tín · Tận tâm · Hiệu quả</h2>
                <p class="section-center-subtitle">Đồng hành cùng bạn từ lúc tìm kiếm đến khi cầm sổ trên tay</p>
            </div>
            <div class="why-us-grid">
                @foreach ($whyUs as $item)
                    <div class="why-us-card">
                        <span class="why-us-icon"><x-icon :name="$item['icon']" size="24" /></span>
                        <h3 class="why-us-title">{{ $item['title'] }}</h3>
                        <p class="why-us-desc">{{ $item['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
