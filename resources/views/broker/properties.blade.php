{{--
    section === 'properties' of BrokerDashboard.jsx: the listing form (new or editing), the search box,
    the status tabs and the list. public/js/dashboard.js shows or hides the fields that depend on the
    category, manages the room rows and previews the chosen pictures.
--}}
@extends('broker.layout')
@use(App\Http\Requests\Broker\ListingForm)
@use(App\Support\Format\ViNumber)
@use(App\Support\Locations)
@use(App\ViewModels\BrokerWorkspace)

@section('dashboard')
    @php
        $value = fn (string $name) => old($name, $form[$name]);
        $category = $value('categorySlug');
        $transaction = $value('transaction');
        $mapInput = (string) $value('mapEmbedInput');
        $mapUrl = trim($mapInput) === '' ? null : ListingForm::extractGoogleMapsEmbedSrc($mapInput);
        $rooms = array_values(array_map(fn ($room) => [
            'label' => (string) ($room['label'] ?? ''),
            'price' => (string) ($room['price'] ?? ''),
            'available' => ($room['available'] ?? true) === true || ($room['available'] ?? null) === '1',
        ], (array) old('rooms', $form['rooms'])));
        $amenities = (array) old('amenities', $form['amenities']);
        $coverUrl = (string) old('coverUrl', $form['coverUrl']);
        $ready = $workspace->profileReady();
        $keep = array_filter(['q' => $query, 'status' => $tab === 'AVAILABLE' ? null : $tab]);
    @endphp

    <form id="listing-form" class="card dashboard-form-card" method="POST" enctype="multipart/form-data" data-listing-form
          action="{{ $editing ? route('broker.properties.update', $editing->id) : route('broker.properties.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <input type="hidden" name="coverUrl" value="{{ $coverUrl }}">
        <div class="dashboard-form-header">
            <div>
                <h2 class="dashboard-section-title">{{ $editing ? 'Chỉnh sửa tin' : 'Đăng tin mới' }}</h2>
                <p class="dashboard-section-subtitle">Tin sẽ dùng thông tin liên hệ trong hồ sơ môi giới của bạn.</p>
            </div>
            @if ($editing)
                <a class="btn btn-ghost btn-sm" href="{{ route('broker.properties', $keep) }}">Hủy sửa</a>
            @endif
        </div>
        @unless ($ready)
            <div class="alert alert-error">
                Vui lòng hoàn tất hồ sơ môi giới trước khi đăng tin. <a class="auth-link" href="{{ route('broker.settings') }}">Mở hồ sơ</a>
            </div>
        @endunless
        <div class="dashboard-listing-grid">
            <div class="auth-field dashboard-listing-span2">
                <label class="auth-field-label" for="listing-title">Tiêu đề</label>
                <input id="listing-title" class="input" name="title" value="{{ $value('title') }}" required>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="listing-category">Danh mục</label>
                <select id="listing-category" class="input" name="categorySlug" data-listing-category>
                    <option value="tro" @selected($category === 'tro')>Trọ</option>
                    <option value="nha" @selected($category === 'nha')>Nhà</option>
                    <option value="dat" @selected($category === 'dat')>Đất</option>
                </select>
            </div>
            <div class="auth-field" data-show-when="not-tro" @if ($category === 'tro') hidden @endif>
                <label class="auth-field-label" for="listing-transaction">Nhu cầu</label>
                <select id="listing-transaction" class="input" name="transaction" data-listing-transaction>
                    <option value="sale" @selected($transaction === 'sale')>Mua bán</option>
                    <option value="rent" @selected($transaction === 'rent')>Cho thuê</option>
                </select>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="listing-ward">Khu vực</label>
                <select id="listing-ward" class="input" name="ward">
                    @foreach (Locations::WARDS as $ward)
                        @continue($ward['code'] === Locations::ALL)
                        <option value="{{ $ward['code'] }}" @selected($value('ward') === $ward['code'])>{{ $ward['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="auth-field dashboard-listing-span2">
                <label class="auth-field-label" for="listing-address">Địa chỉ</label>
                <input id="listing-address" class="input" name="address" value="{{ $value('address') }}" required>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="listing-price">Giá (VNĐ)</label>
                <input id="listing-price" class="input" type="number" min="0" name="price" value="{{ $value('price') }}" required>
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="listing-length">Chiều dài (m)</label>
                <input id="listing-length" class="input" type="number" min="0" step="0.01" name="length" value="{{ $value('length') }}">
            </div>
            <div class="auth-field">
                <label class="auth-field-label" for="listing-width">Chiều rộng (m)</label>
                <input id="listing-width" class="input" type="number" min="0" step="0.01" name="width" value="{{ $value('width') }}">
            </div>
            <div class="auth-field dashboard-listing-span2" data-map-embed data-map-error="{{ ListingForm::MAP_EMBED_ERROR }}">
                <label class="auth-field-label" for="listing-map">Mã nhúng Google Maps</label>
                <textarea id="listing-map" class="input" rows="3" name="mapEmbedInput" aria-label="Mã nhúng Google Maps"
                          placeholder='Dán nguyên đoạn <iframe src="https://www.google.com/maps/embed?...">...'
                          data-map-input>{{ $mapInput }}</textarea>
                <p class="form-error" data-map-error-text @if ($mapInput === '' || trim($mapInput) === '' || $mapUrl) hidden @endif>{{ ListingForm::MAP_EMBED_ERROR }}</p>
                <iframe class="location-embed-preview" title="Xem trước vị trí" loading="lazy" data-map-preview
                        @if ($mapUrl) src="{{ $mapUrl }}" @else hidden @endif></iframe>
                <p class="form-hint">Trên Google Maps: bấm Chia sẻ → Nhúng bản đồ → Sao chép HTML, dán nguyên vào đây.</p>
            </div>
            <div class="auth-field" data-show-when="nha-rent" @unless ($category === 'nha' && $transaction === 'rent') hidden @endunless>
                <label class="auth-field-label" for="listing-house-type">Loại nhà</label>
                <select id="listing-house-type" class="input" name="houseType">
                    <option value="tret" @selected($value('houseType') === 'tret')>Trệt</option>
                    <option value="lau" @selected($value('houseType') === 'lau')>Lầu</option>
                </select>
            </div>
            <div class="auth-field" data-show-when="not-dat" @if ($category === 'dat') hidden @endif>
                <label class="auth-field-label" for="listing-bedrooms">Phòng ngủ</label>
                <input id="listing-bedrooms" class="input" type="number" min="0" name="bedrooms" value="{{ $value('bedrooms') }}">
            </div>
            <div class="auth-field" data-show-when="not-dat" @if ($category === 'dat') hidden @endif>
                <label class="auth-field-label" for="listing-bathrooms">Nhà vệ sinh</label>
                <input id="listing-bathrooms" class="input" type="number" min="0" name="bathrooms" value="{{ $value('bathrooms') }}">
            </div>
            <div class="form-group dashboard-listing-span3" data-show-when="tro" data-rooms data-next-index="{{ count($rooms) }}" @unless ($category === 'tro') hidden @endunless>
                <label class="auth-field-label">Danh sách phòng trong dãy trọ</label>
                <div class="dashboard-room-quickadd">
                    <input class="input" type="number" min="1" value="1" aria-label="Số lượng phòng thêm nhanh" data-quick-count>
                    <input class="input" type="text" value="P." aria-label="Tiền tố tên phòng" data-quick-prefix>
                    <input class="input" type="number" min="0" placeholder="Giá mặc định" aria-label="Giá mặc định phòng thêm nhanh" data-quick-price>
                    <button type="button" class="btn btn-secondary btn-sm" data-quick-add>Thêm nhanh</button>
                </div>
                <p class="form-hint" data-rooms-empty @if (count($rooms) > 0) hidden @endif>Chưa có phòng nào — dùng &quot;Thêm nhanh&quot; để thêm cả dãy, hoặc thêm từng phòng.</p>
                <div class="dashboard-room-list" data-rooms-list @if (count($rooms) === 0) hidden @endif>
                    @foreach ($rooms as $index => $room)
                        @include('broker.partials.room-row', ['index' => $index, 'room' => $room])
                    @endforeach
                </div>
                <template data-room-template>
                    @include('broker.partials.room-row', ['index' => '__INDEX__', 'room' => ['label' => '', 'price' => '', 'available' => true]])
                </template>
                <button type="button" class="btn btn-ghost btn-sm dashboard-room-add-btn" data-room-add>
                    <x-icon name="Plus" :size="16" /> Thêm 1 phòng
                </button>
            </div>
            <div class="auth-field dashboard-listing-span3">
                <label class="auth-field-label" for="listing-cover">Ảnh đại diện</label>
                <input id="listing-cover" class="input" type="file" name="coverFile" accept="image/png,image/jpeg,image/webp,image/gif" data-file-preview="cover">
                <p class="form-hint">Tỷ lệ 4:3 — tối thiểu 800×600px. Ảnh sẽ được cắt tự động khi hiển thị.</p>
                <div class="dashboard-cover-preview" data-file-preview-box="cover" @if ($coverUrl === '') hidden @endif>
                    <img @if ($coverUrl !== '') src="{{ $coverUrl }}" @endif alt="Ảnh đại diện tin đăng" width="800" height="600" data-file-preview-target="cover">
                </div>
            </div>
            <div class="auth-field dashboard-listing-span3">
                <label class="auth-field-label" for="listing-gallery">Ảnh bổ sung (tùy chọn)</label>
                <input id="listing-gallery" class="input" type="file" name="galleryFiles[]" accept="image/png,image/jpeg,image/webp,image/gif" multiple data-gallery-input>
                <p class="form-hint">Tỷ lệ 4:3 — tối thiểu 800×600px mỗi ảnh.</p>
                <div class="dashboard-gallery-grid" data-gallery-previews hidden></div>
            </div>
            <div class="auth-field dashboard-listing-span3">
                <label class="auth-field-label" for="listing-description">Mô tả</label>
                <textarea id="listing-description" class="input" name="description">{{ $value('description') }}</textarea>
            </div>
            <div class="form-group dashboard-listing-span3">
                <label class="auth-field-label">Tiện ích</label>
                <div class="amenity-checkboxes">
                    @foreach ($amenityOptions as $amenity)
                        <label class="amenity-checkbox-label">
                            <input type="checkbox" name="amenities[]" value="{{ $amenity }}" @checked(in_array($amenity, $amenities, true))>
                            {{ $amenity }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
        <button class="auth-btn dashboard-submit-btn" type="submit" @disabled(! $ready)>
            <x-icon :name="$editing ? 'Check' : 'Plus'" :size="16" class="icon-inverse" />
            {{ $editing ? 'Lưu chỉnh sửa' : 'Đăng tin' }}
        </button>
    </form>

    <form class="dashboard-search-bar" method="GET" action="{{ route('broker.properties') }}">
        @if ($tab !== 'AVAILABLE')
            <input type="hidden" name="status" value="{{ $tab }}">
        @endif
        <label class="dashboard-search-label">
            <span class="sr-only">Tìm tin đăng</span>
            <x-icon name="Search" :size="16" class="icon-muted dashboard-search-icon" />
            <input class="input dashboard-search-input" name="q" placeholder="Tìm theo tiêu đề, địa chỉ, giá..." value="{{ $query }}" data-autosubmit>
        </label>
        <p class="dashboard-search-count">{{ count($matching) }}/{{ count($workspace->listings) }} tin phù hợp</p>
    </form>

    <div class="dashboard-status-tabs">
        @foreach (BrokerWorkspace::STATUS_TABS as $id => $label)
            <a class="dashboard-status-tab{{ $tab === $id ? ' is-active' : '' }}"
               href="{{ route('broker.properties', array_filter(['q' => $query, 'status' => $id === 'AVAILABLE' ? null : $id])) }}">
                {{ $label }}
                <span class="dashboard-status-tab-count">{{ $tabCounts[$id] }}</span>
            </a>
        @endforeach
    </div>

    <x-dashboard.panel :title="BrokerWorkspace::STATUS_TABS[$tab]" :count="count($tabListings).' tin'">
        @if (count($tabListings) === 0)
            <x-dashboard.state-block title="Không có tin ở trạng thái này" description="Chọn trạng thái khác hoặc đổi từ khóa tìm kiếm." />
        @else
            <div class="dashboard-listing-list">
                @foreach ($tabListings as $listing)
                    @php $hidden = $listing->rawStatus === 'HIDDEN'; @endphp
                    <div class="dashboard-listing-row">
                        <div class="dashboard-listing-thumb-wrap">
                            <x-listing-thumb class="dashboard-listing-thumb" :src="$listing->image" :alt="$listing->title" width="160" height="120" />
                            <div class="dashboard-listing-thumb-badge">
                                <x-dashboard.status-badge :tone="BrokerWorkspace::statusTone($listing)">{{ $listing->statusLabel }}</x-dashboard.status-badge>
                            </div>
                        </div>
                        <div class="dashboard-listing-body">
                            <h4 class="dashboard-listing-title">{{ $listing->title }}</h4>
                            <p class="dashboard-listing-address">{{ $listing->address }}</p>
                            <p class="dashboard-listing-price">{{ $listing->priceLabel }}</p>
                            <div class="dashboard-listing-meta">
                                <span>{{ ViNumber::plain($listing->area) }}m²</span>
                            </div>
                        </div>
                        <div class="dashboard-listing-actions">
                            <form method="POST" action="{{ route('broker.properties.status', $listing->id) }}">
                                @csrf
                                @method('PATCH')
                                <select class="input" name="status" aria-label="Trạng thái tin" data-autosubmit>
                                    <option value="AVAILABLE" @selected($listing->rawStatus === 'AVAILABLE')>Đang hiển thị</option>
                                    <option value="HIDDEN" @selected($listing->rawStatus === 'HIDDEN')>Đã ẩn</option>
                                    <option value="RENTED" @selected($listing->rawStatus === 'RENTED')>Đã thuê</option>
                                    <option value="SOLD" @selected($listing->rawStatus === 'SOLD')>Đã bán</option>
                                </select>
                            </form>
                            <div class="dashboard-listing-btns">
                                <a class="btn btn-ghost btn-sm" href="{{ route('broker.properties', array_merge($keep, ['edit' => $listing->id])) }}#listing-form" aria-label="Chỉnh sửa tin">
                                    <x-icon name="Pencil" :size="16" class="icon-brand" />
                                </a>
                                <form method="POST" action="{{ route('broker.properties.status', $listing->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $hidden ? 'AVAILABLE' : 'HIDDEN' }}">
                                    <button class="btn btn-ghost btn-sm" type="submit" aria-label="{{ $hidden ? 'Hiện tin' : 'Ẩn tin' }}">
                                        <x-icon :name="$hidden ? 'Eye' : 'EyeOff'" :size="16" class="icon-muted" />
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('broker.properties.destroy', $listing->id) }}" data-confirm="Xóa tin đăng này?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit" aria-label="Xóa tin">
                                        <x-icon name="Trash2" :size="16" class="icon-muted" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-dashboard.panel>
@endsection
