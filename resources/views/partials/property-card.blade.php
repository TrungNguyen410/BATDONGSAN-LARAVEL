{{-- Port of components/PropertyCard.jsx. Expects $property (App\ViewModels\ListingView). --}}
@php
    $href = route('properties.show', $property->id);
    $closedLabel = $property->closedLabel();
    $place = $property->place();
    $priceLabel = $property->cardPriceLabel();
    $facts = $property->facts();
@endphp
<article class="pcard">
    <a href="{{ $href }}" class="pcard-media pcard-link" tabindex="-1" aria-hidden="true">
        @if ($property->image !== '')
            {{-- A URL being present does not mean the photo loads: a broken one falls back to the empty frame. --}}
            <img class="pcard-img" src="{{ $property->image }}" alt="" width="400" height="300" loading="lazy" data-fallback-empty>
            <span class="pcard-img-empty" hidden><x-icon name="Image" size="20" />Chưa có ảnh</span>
        @else
            <span class="pcard-img-empty"><x-icon name="Image" size="20" />Chưa có ảnh</span>
        @endif
        @if ($property->cardCategoryLabel() !== null)
            <span class="pcard-chip">{{ $property->cardCategoryLabel() }}</span>
        @endif
        @if ($closedLabel !== null)
            <span class="pcard-state">{{ $closedLabel }}</span>
        @endif
    </a>

    <div class="pcard-body">
        <p class="{{ $priceLabel !== '' ? 'pcard-price' : 'pcard-price pcard-price-empty' }}">
            {{ $priceLabel !== '' ? $priceLabel : 'Giá thương lượng' }}
        </p>

        @if ($facts !== [])
            <p class="pcard-facts">
                @foreach ($facts as $fact)
                    <span class="pcard-fact">
                        @if (! $loop->first)
                            <span class="pcard-fact-sep" aria-hidden="true">·</span>
                        @endif
                        <x-icon :name="$fact['icon']" size="14" />
                        {{ $fact['text'] }}
                    </span>
                @endforeach
            </p>
        @endif

        @if ($place !== '')
            <p class="pcard-ward"><x-icon name="MapPin" size="14" />{{ $place }}</p>
        @endif

        <a href="{{ $href }}" class="pcard-title pcard-link">{{ $property->title }}</a>
    </div>
</article>
