{{-- Port of pages/PropertyDetailPage.jsx (with components/property/RoomList.jsx). --}}
@extends('layouts.main')

@use('App\Support\Format\ViNumber')
@use('App\ViewModels\ListingView')

@section('page_title', $property->title.' — Công Tín Land')
@section('description', 'Thông tin chi tiết bất động sản tại Trà Vinh: giá, diện tích, pháp lý, tiện ích và liên hệ môi giới.')

@php
    // Amenity keyword → icon, first match wins.
    $amenityIcons = [
        ['/giường|bed/iu', 'BedDouble'],
        ['/tủ lạnh|refrigerator/iu', 'Refrigerator'],
        ['/máy lạnh|điều hòa|air con/iu', 'AirVent'],
        ['/wifi|internet/iu', 'Wifi'],
        ['/nước nóng|water heater/iu', 'ShowerHead'],
        ['/tủ quần áo|wardrobe/iu', 'Package'],
        ['/gác|loft/iu', 'Layers'],
        ['/bếp|cooking|kitchen/iu', 'Utensils'],
        ['/máy giặt|washer/iu', 'WashingMachine'],
        ['/sofa|ghế/iu', 'Sofa'],
        ['/tv|tivi|television/iu', 'Tv'],
        ['/camera|an ninh/iu', 'ShieldCheck'],
        ['/sân vườn|garden/iu', 'Sparkles'],
        ['/gara|garage/iu', 'Car'],
        ['/sân thượng|rooftop/iu', 'Wind'],
        ['/bơm nước|water pump/iu', 'Droplets'],
        ['/cửa bảo vệ|security door/iu', 'Lock'],
        ['/xe|parking|bãi giữ/iu', 'Car'],
    ];
    $amenityIcon = function (string $label) use ($amenityIcons): string {
        foreach ($amenityIcons as [$pattern, $icon]) {
            if (preg_match($pattern, $label) === 1) {
                return $icon;
            }
        }

        return 'Check';
    };
    $costConfig = [
        ['key' => 'electricity', 'label' => 'Điện', 'icon' => 'Zap'],
        ['key' => 'water', 'label' => 'Nước', 'icon' => 'Droplets'],
        ['key' => 'service', 'label' => 'Dịch vụ', 'icon' => 'Wrench'],
        ['key' => 'parking', 'label' => 'Giữ xe', 'icon' => 'Car'],
    ];
    $conditionLabels = [
        'toilet' => 'Toilet', 'hours' => 'Giờ giấc', 'washer' => 'Máy giặt', 'window' => 'Cửa sổ',
        'balcony' => 'Ban công', 'pets' => 'Thú cưng', 'parking' => 'Chỗ để xe', 'ev' => 'Sạc xe điện',
    ];

    $categoryLabel = match ($property->category) {
        'tro' => 'Phòng trọ',
        'dat' => 'Đất',
        default => 'Nhà',
    };
    $broker = $property->broker;
    $brokerName = $broker['name'] !== '' ? $broker['name'] : 'Công Tín Land';
    $isTro = $property->category === 'tro';
    $hasCosts = $property->costs !== null && $property->costs !== [];
    $hasConditions = $property->conditions !== null && $property->conditions !== [];
    $hasRooms = $isTro && $property->rooms !== [];
@endphp

@section('content')
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <x-icon name="ChevronRight" size="14" class="icon-muted" />
            <a href="{{ route('properties.search') }}">Cho thuê</a>
            <x-icon name="ChevronRight" size="14" class="icon-muted" />
            <span class="breadcrumb-current">{{ $property->title }}</span>
        </nav>

        <div class="detail-layout">
            <div class="detail-main">
                @include('partials.image-gallery', ['images' => $galleryImages, 'title' => $property->title])

                {{-- Block 1: basic info --}}
                <div class="card card-section">
                    <div class="filter-bar-inner mb-12">
                        <span class="badge badge-success">{{ $property->statusLabel }}</span>
                        <span class="badge badge-neutral">{{ $categoryLabel }}</span>
                    </div>
                    <h1 class="text-display-lg mb-12">{{ $property->title }}</h1>
                    <div class="filter-bar-inner detail-address mb-16">
                        <x-icon name="MapPin" size="16" class="icon-muted flex-shrink-0" />
                        <span>{{ $property->address }}</span>
                    </div>
                    <div class="detail-price detail-price-rule">{{ $property->priceLabel }}</div>

                    {{-- The React condition always holds: direction falls back to "Đang cập nhật". --}}
                    <div class="detail-meta-grid mt-16">
                        @if ($property->area > 0)
                            <div class="detail-meta-item">
                                <x-icon name="Ruler" size="18" class="icon-muted" />
                                <span class="detail-meta-label">Diện tích</span>
                                <span class="detail-meta-value">{{ ViNumber::plain($property->area) }} m²</span>
                            </div>
                        @endif
                        @if ($property->bedrooms > 0)
                            <div class="detail-meta-item">
                                <x-icon name="Bed" size="18" class="icon-muted" />
                                <span class="detail-meta-label">Phòng ngủ</span>
                                <span class="detail-meta-value">{{ ViNumber::plain($property->bedrooms) }}</span>
                            </div>
                        @endif
                        @if ($property->bathrooms > 0)
                            <div class="detail-meta-item">
                                <x-icon name="Bath" size="18" class="icon-muted" />
                                <span class="detail-meta-label">Nhà vệ sinh</span>
                                <span class="detail-meta-value">{{ ViNumber::plain($property->bathrooms) }}</span>
                            </div>
                        @endif
                        @if ($property->direction !== '' && $property->direction !== 'Đang cập nhật')
                            <div class="detail-meta-item">
                                <x-icon name="Sun" size="18" class="icon-muted" />
                                <span class="detail-meta-label">Hướng</span>
                                <span class="detail-meta-value">{{ $property->direction }}</span>
                            </div>
                        @endif
                    </div>

                    @if ($property->amenities !== [])
                        <div class="amenity-grid mt-20">
                            @foreach ($property->amenities as $label)
                                <div class="amenity-item">
                                    <x-icon :name="$amenityIcon($label)" size="16" class="icon-accent" />
                                    <span>{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Block 2: costs (cost.value is a preformatted display string) --}}
                @if ($hasCosts)
                    <div class="card p-24 mt-16">
                        <h2 class="detail-block-title">
                            <x-icon name="DollarSign" size="18" class="icon-accent" />
                            Chi phí &amp; Điều kiện
                        </h2>
                        <div class="cost-list">
                            @foreach ($costConfig as $config)
                                @php($cost = $property->costs[$config['key']] ?? null)
                                @continue(empty($cost))
                                <div class="cost-row">
                                    <div class="cost-row-left">
                                        <x-icon :name="$config['icon']" size="15" class="icon-muted" />
                                        {{ $config['label'] }}
                                    </div>
                                    <div class="cost-row-right">
                                        @if (is_array($cost) && ! empty($cost['free']))
                                            <span class="badge-free">Miễn phí</span>
                                        @else
                                            {{ is_array($cost) && is_scalar($cost['value'] ?? null) ? $cost['value'] : '' }}
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Block 3: conditions --}}
                @if ($hasConditions)
                    <div class="card p-24 mt-16">
                        <h2 class="detail-block-title">
                            <x-icon name="Info" size="18" class="icon-accent" />
                            Thông tin chi tiết
                        </h2>
                        <div class="conditions-grid">
                            @foreach ($property->conditions as $key => $value)
                                @continue(! isset($conditionLabels[$key]) || empty($value) || ! is_scalar($value))
                                <div class="conditions-item">
                                    <span class="conditions-label">{{ $conditionLabels[$key] }}</span>
                                    <span class="conditions-value">{{ $value }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Block 4: description --}}
                <div class="card p-24 mt-16">
                    <h2 class="detail-block-title">
                        <x-icon name="FileText" size="18" class="icon-muted" />
                        Mô tả
                    </h2>
                    <p class="detail-description whitespace-pre">{{ $property->description }}</p>
                </div>

                @if ($property->mapEmbedUrl !== null)
                    {{-- The React heading icon (MapPinned) is not in Icon.jsx's map, so none is drawn. --}}
                    <section class="card p-24 mt-16" aria-label="Vị trí bất động sản">
                        <h2 class="detail-block-title">Vị trí trên bản đồ</h2>
                        <iframe class="property-map" title="Bản đồ vị trí bất động sản" src="{{ $property->mapEmbedUrl }}"
                                loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </section>
                @endif

                {{-- Block 6: room list, trọ only --}}
                @if ($hasRooms)
                    <div class="card p-24 mt-16">
                        <h2 class="detail-block-title">
                            <x-icon name="BedDouble" size="18" class="icon-accent" />
                            Danh sách phòng trống
                        </h2>
                        <div class="room-list">
                            @foreach ($property->rooms as $room)
                                @php($available = ! empty($room['available']))
                                <div class="room-list-item{{ $available ? ' room-list-item--available' : '' }}">
                                    <div class="room-list-info">
                                        <x-icon name="BedDouble" size="16" class="icon-muted" />
                                        <span class="room-list-label">{{ is_scalar($room['label'] ?? null) ? $room['label'] : '' }}</span>
                                    </div>
                                    <div class="room-list-right">
                                        <span class="room-list-price">{{ ListingView::formatRoomPrice($room['price'] ?? null) }}</span>
                                        @if ($available)
                                            <span class="badge badge-success room-list-badge">Còn trống</span>
                                        @else
                                            <span class="badge badge-neutral room-list-badge">Đã thuê</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right column: broker contact + booking --}}
            <div class="detail-sidebar">
                <div class="contact-card">
                    <div class="contact-card-broker">
                        @if ($broker['avatarUrl'] !== '')
                            <img alt="" class="contact-avatar" src="{{ $broker['avatarUrl'] }}" width="56" height="56">
                        @else
                            <span class="contact-avatar contact-avatar-initial" aria-hidden="true">{{ mb_substr($brokerName, 0, 1) }}</span>
                        @endif
                        <div>
                            <p class="contact-card-name">{{ $brokerName }}</p>
                            <p class="contact-card-verified">
                                <x-icon name="ShieldCheck" size="14" class="icon-accent" />
                                Môi giới uy tín
                            </p>
                        </div>
                    </div>

                    <div class="contact-buttons">
                        @if ($broker['phone'] !== '')
                            <div class="contact-phone-zalo">
                                <a href="tel:{{ preg_replace('/\s+/u', '', $broker['phone']) }}" class="contact-phone-zalo-call">
                                    <x-icon name="Phone" size="18" />
                                    Gọi ngay: {{ $broker['phone'] }}
                                </a>
                            </div>
                        @endif
                        @if ($broker['facebook'] !== '')
                            <a href="{{ $broker['facebook'] }}" target="_blank" rel="noopener noreferrer" class="contact-btn-facebook">
                                <x-icon name="Facebook" size="18" />
                                Facebook
                            </a>
                        @endif
                        @if ($broker['tiktok'] !== '')
                            <a href="{{ $broker['tiktok'] }}" target="_blank" rel="noopener noreferrer" class="contact-btn-tiktok">
                                <x-icon name="TikTok" size="18" />
                                TikTok
                            </a>
                        @endif
                    </div>

                    <p class="contact-footer-note">Vui lòng báo bạn xem tin trên Công Tín Land</p>
                </div>

                @include('partials.booking-form', [
                    'propertyId' => $property->id,
                    'step' => $bookingStep,
                    'pendingPhone' => $pendingPhone,
                ])
            </div>
        </div>
    </div>
@endsection
