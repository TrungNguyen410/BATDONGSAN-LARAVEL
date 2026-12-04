{{--
    A listing photo in its frame. Without a photo, or when the photo fails to load (app.js swaps in the
    next sibling), the same frame shows a placeholder instead of a broken image.
--}}
@props(['src' => '', 'alt' => '', 'width', 'height'])
@if ($src !== '')
    <img {{ $attributes->merge(['class' => '']) }} src="{{ $src }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}" loading="lazy" data-fallback-empty>
    <span {{ $attributes->merge(['class' => 'thumb-empty']) }} hidden><x-icon name="Image" size="16" /><span class="sr-only">Chưa có ảnh</span></span>
@else
    <span {{ $attributes->merge(['class' => 'thumb-empty']) }}><x-icon name="Image" size="16" /><span class="sr-only">Chưa có ảnh</span></span>
@endif
