{{-- Port of pages/SearchPage.jsx and components/Pagination.jsx. --}}
@extends('layouts.main')

@use('App\Support\Locations')
@use('App\ViewModels\SearchFilters')

@section('page_title', 'Tìm kiếm bất động sản — Công Tín Land')
@section('description', 'Tìm phòng trọ, nhà bán và đất nền tại Trà Vinh theo phường, mức giá và diện tích.')

@php
    $subtitle = $filters->subtitle();
    $current = $filters->page + 1;
    $pageUrl = fn (int $number) => route('properties.search', $filters->urlParams() + ($number > 1 ? ['page' => $number] : []));
@endphp

@section('content')
    <div class="page-header">
        <div class="container">
            <h1 class="page-header-title">Nhà đất bán tại Trà Vinh</h1>
            @if ($subtitle !== '')
                <p class="page-header-subtitle">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    <div class="container">
        <div class="search-layout">
            {{-- Filter sidebar: applied with "Tìm kiếm ngay", as in React. --}}
            <aside class="filter-sidebar">
                <h2 class="text-display-sm filter-sidebar-heading">Bộ lọc tìm kiếm</h2>
                <form method="GET" action="{{ route('properties.search') }}" data-clean-query data-search-filters
                      data-price-groups='@json(SearchFilters::PRICE_GROUPS)'>
                    <input type="hidden" name="transaction" value="{{ $filters->transaction }}" data-filter-transaction>
                    @if ($filters->broker !== '')
                        <input type="hidden" name="broker" value="{{ $filters->broker }}">
                        <input type="hidden" name="brokerName" value="{{ $filters->brokerName }}">
                    @endif
                    @if ($filters->sort !== 'newest')
                        <input type="hidden" name="sort" value="{{ $filters->sort }}">
                    @endif

                    <div class="filter-group">
                        <label class="filter-label" for="filter-query">Từ khóa</label>
                        <input id="filter-query" class="input" name="query" placeholder="Ví dụ: Trà Vinh, Phường 6..."
                               value="{{ $filters->query }}">
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="filter-category">Danh mục</label>
                        <select id="filter-category" class="input" name="category" data-filter-category>
                            <option value="all">Tất cả</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category['slug'] }}" @selected($filters->category === $category['slug'])>{{ $category['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tab-bar" data-filter-tabs @if (! $filters->showsTransactionTabs()) hidden @endif>
                        <button type="button" class="tab-btn{{ $filters->transaction === 'sale' ? ' is-active' : '' }}" data-transaction="sale">Mua</button>
                        <button type="button" class="tab-btn{{ $filters->transaction === 'rent' ? ' is-active' : '' }}" data-transaction="rent">Thuê</button>
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="filter-ward">Khu vực</label>
                        <select id="filter-ward" class="input" name="ward">
                            @foreach (Locations::WARDS as $ward)
                                <option value="{{ $ward['code'] }}" @selected($filters->ward === $ward['code'])>{{ $ward['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="filter-price" data-filter-price-label>{{ $filters->priceLabel() }}</label>
                        <select id="filter-price" class="input" data-price-select>
                            @foreach ($filters->priceOptions() as [$label, $min, $max])
                                <option value="{{ $min }}-{{ $max }}" @selected($filters->priceValue() === $min.'-'.$max)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="minPrice" value="{{ $filters->minPrice }}" data-price-min>
                        <input type="hidden" name="maxPrice" value="{{ $filters->maxPrice }}" data-price-max>
                    </div>

                    <div class="filter-group" data-filter-house-type @if (! $filters->showsHouseType()) hidden @endif>
                        <label class="filter-label" for="filter-house-type">Loại nhà</label>
                        <select id="filter-house-type" class="input" name="houseType">
                            <option value="all">Tất cả</option>
                            <option value="tret" @selected($filters->houseType === 'tret')>Trệt</option>
                            <option value="lau" @selected($filters->houseType === 'lau')>Lầu</option>
                        </select>
                    </div>

                    <div class="filter-group" data-filter-area @if (! $filters->showsArea()) hidden @endif>
                        <label class="filter-label" for="filter-min-area">Diện tích (m²)</label>
                        <div class="filter-bar-inner">
                            <input id="filter-min-area" class="input" name="minArea" placeholder="Từ" type="number" value="{{ $filters->minArea }}">
                            <input class="input" name="maxArea" placeholder="Đến" type="number" value="{{ $filters->maxArea }}" aria-label="Diện tích đến">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">Tìm kiếm ngay</button>
                </form>
            </aside>

            <section id="ket-qua">
                <div class="results-toolbar">
                    <span class="results-count">{{ $totalElements }} kết quả</span>
                    <form class="filter-bar-inner" method="GET" action="{{ route('properties.search') }}#ket-qua" data-clean-query>
                        @foreach ($filters->urlParams() as $name => $value)
                            @continue($name === 'sort')
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        <label class="results-count" for="sort-select">Sắp xếp:</label>
                        <select id="sort-select" class="sort-select" name="sort" data-autosubmit>
                            @foreach (SearchFilters::SORT_OPTIONS as $value => $label)
                                <option value="{{ $value }}" @selected($filters->sort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="btn btn-ghost btn-sm">Áp dụng</button></noscript>
                    </form>
                </div>

                @if ($error !== '')
                    <div class="alert alert-error">{{ $error }}</div>
                @endif

                <div data-testid="property-grid" class="grid-3">
                    @forelse ($listings as $property)
                        @include('partials.property-card', ['property' => $property])
                    @empty
                        <div class="card empty-state">
                            <h2 class="empty-state-title">Chưa có tin phù hợp</h2>
                            <p class="empty-state-desc">Hãy thử nới bộ lọc hoặc chọn khu vực khác.</p>
                        </div>
                    @endforelse
                </div>

                @if ($totalPages > 1)
                    <nav class="pagination" aria-label="Phân trang">
                        @if ($current > 1)
                            <a class="pagination-btn" href="{{ $pageUrl($current - 1) }}#ket-qua"><x-icon name="ChevronLeft" size="16" /> Trước</a>
                        @else
                            <button type="button" class="pagination-btn" disabled><x-icon name="ChevronLeft" size="16" /> Trước</button>
                        @endif
                        <div class="pagination-pages">
                            @foreach (SearchFilters::pageList($current, $totalPages) as $item)
                                @if ($item === '...')
                                    <span class="pagination-ellipsis">…</span>
                                @elseif ($item === $current)
                                    <a class="pagination-page-btn is-active" href="{{ $pageUrl($item) }}#ket-qua" aria-current="page">{{ $item }}</a>
                                @else
                                    <a class="pagination-page-btn" href="{{ $pageUrl($item) }}#ket-qua">{{ $item }}</a>
                                @endif
                            @endforeach
                        </div>
                        @if ($current < $totalPages)
                            <a class="pagination-btn" href="{{ $pageUrl($current + 1) }}#ket-qua">Tiếp <x-icon name="ChevronRight" size="16" /></a>
                        @else
                            <button type="button" class="pagination-btn" disabled>Tiếp <x-icon name="ChevronRight" size="16" /></button>
                        @endif
                    </nav>
                @endif
            </section>
        </div>
    </div>
@endsection
