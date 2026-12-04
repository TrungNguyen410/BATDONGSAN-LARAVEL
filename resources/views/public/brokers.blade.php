{{-- Port of pages/BrokersPage.jsx. Filters apply on change (live in React). --}}
@extends('layouts.main')

@use('App\Http\Controllers\Public\BrokerDirectoryController')
@use('App\Support\Locations')

@section('page_title', 'Đội ngũ môi giới — Công Tín Land')
@section('description', 'Đội ngũ môi giới Công Tín Land am hiểu thị trường Trà Vinh, đồng hành từ lúc xem nhà đến khi công chứng.')

@section('content')
    <div class="page-header">
        <div class="container">
            <p class="page-header-eyebrow">Môi giới</p>
            <h1 class="page-header-title">Hồ sơ môi giới Công Tín Land</h1>
        </div>
    </div>

    <section class="section">
        <div class="container">
            <form class="filter-bar-inner mb-32" method="GET" action="{{ route('brokers.index') }}" data-clean-query>
                <input class="input" name="query" placeholder="Tìm theo tên" value="{{ $query }}" aria-label="Tìm theo tên" data-autosubmit>
                <select class="input" name="ward" aria-label="Khu vực" data-autosubmit>
                    @foreach (Locations::WARDS as $item)
                        <option value="{{ $item['code'] }}" @selected($ward === $item['code'])>{{ $item['label'] }}</option>
                    @endforeach
                </select>
                <select class="input" name="sort" aria-label="Sắp xếp" data-autosubmit>
                    @foreach (BrokerDirectoryController::SORT_OPTIONS as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="btn btn-ghost btn-sm">Lọc</button></noscript>
            </form>

            @if ($brokers === [])
                <p class="pcard-grid-empty">Chưa tìm thấy môi giới phù hợp.</p>
            @else
                <div class="broker-grid">
                    @foreach ($brokers as $broker)
                        <article class="broker-profile-card">
                            <div class="broker-profile-header">
                                @if ($broker->avatarUrl !== '')
                                    <img class="broker-avatar-img" src="{{ $broker->avatarUrl }}" alt="{{ $broker->name }}" width="72" height="72">
                                @else
                                    <div class="broker-avatar-circle">{{ mb_substr($broker->name, 0, 1) }}</div>
                                @endif

                                <div class="broker-profile-info">
                                    <div class="card-title-row mb-4">
                                        <div><h2 class="broker-profile-name">{{ $broker->name }}</h2></div>
                                        <span class="badge badge-neutral flex-shrink-0">Top {{ $loop->iteration }}</span>
                                    </div>

                                    <div class="broker-metric-grid">
                                        <div class="broker-metric">
                                            <div class="broker-metric-value">{{ $broker->closedDeals }}</div>
                                            <div class="broker-metric-label">Đã bán</div>
                                        </div>
                                        <div class="broker-metric">
                                            <div class="broker-metric-value">{{ count($broker->listings) }}</div>
                                            <div class="broker-metric-label">Tin đăng</div>
                                        </div>
                                    </div>

                                    <div class="broker-specialty-tags">
                                        @foreach ($broker->specialties as $item)
                                            <span class="specialty-tag">{{ $item }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="broker-listings-stack">
                                @foreach (array_slice($broker->listings, 0, 3) as $listing)
                                    <a href="{{ route('properties.show', $listing->id) }}" class="broker-listing-link">
                                        <x-listing-thumb class="broker-listing-thumb" :src="$listing->image" :alt="$listing->title" width="48" height="36" />
                                        <span class="broker-listing-title">{{ $listing->title }}</span>
                                        <x-icon name="ChevronRight" size="16" class="icon-muted" />
                                    </a>
                                @endforeach
                            </div>

                            <div class="broker-card-footer">
                                <div class="broker-card-socials">
                                    @if ($broker->facebook !== '')
                                        <a class="broker-card-social-icon" href="{{ $broker->facebook }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                                            <x-icon name="Facebook" size="16" />
                                        </a>
                                    @endif
                                    @if ($broker->tiktok !== '')
                                        <a class="broker-card-social-icon" href="{{ $broker->tiktok }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok">
                                            <x-icon name="TikTok" size="16" />
                                        </a>
                                    @endif
                                </div>
                                <a class="broker-card-viewall"
                                   href="{{ route('properties.search', ['broker' => $broker->email, 'brokerName' => $broker->name]) }}">
                                    Xem tất cả
                                    <x-icon name="ArrowRight" size="16" class="icon-brand" />
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
