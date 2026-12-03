{{-- Port of components/ImageGallery.jsx. Expects $images (list of URLs) and $title. Navigation runs in js/app.js. --}}
@if ($images === [])
    <div class="gallery-placeholder">Không có ảnh</div>
@else
    @php($multiple = count($images) > 1)
    <div class="gallery" data-gallery data-gallery-images='@json($images)'>
        <div class="gallery-main">
            <img alt="{{ $title }}" class="gallery-main-img" id="main-gallery-image" loading="eager" src="{{ $images[0] }}" width="1200" height="900" data-gallery-main>
            @if ($multiple)
                <button aria-label="Xem ảnh trước" class="gallery-nav gallery-nav-prev" type="button" data-gallery-prev>
                    <x-icon name="ChevronLeft" size="20" />
                </button>
                <button aria-label="Xem ảnh tiếp theo" class="gallery-nav gallery-nav-next" type="button" data-gallery-next>
                    <x-icon name="ChevronRight" size="20" />
                </button>
            @endif
            <div class="gallery-counter">
                <x-icon name="Image" size="15" />
                <span data-gallery-counter>1 / {{ count($images) }}</span>
            </div>
        </div>
        @if ($multiple)
            <div aria-label="Danh sách ảnh bài đăng" class="gallery-thumbs">
                @foreach ($images as $image)
                    <button aria-label="Xem ảnh {{ $loop->iteration }}" class="gallery-thumb{{ $loop->first ? ' is-active' : '' }}"
                            type="button" data-gallery-thumb="{{ $loop->index }}">
                        <img alt="Ảnh thu nhỏ {{ $loop->iteration }}" loading="lazy" src="{{ $image }}" width="84" height="60">
                    </button>
                @endforeach
            </div>
        @endif
    </div>
@endif
