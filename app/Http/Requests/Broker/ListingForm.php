<?php

namespace App\Http\Requests\Broker;

use App\Models\Property;
use App\Support\Http\Input;
use App\ViewModels\ListingView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * The listing form of BrokerDashboard.jsx: propertyPayload() and extractGoogleMapsEmbedSrc() build
 * the same JSON body React sent, then the CreatePropertyRequest/UpdatePropertyRequest rules run on it.
 */
class ListingForm
{
    public const AMENITIES = ['Wifi', 'Điều hòa', 'Gác lửng', 'WC riêng', 'Chỗ để xe', 'Máy giặt', 'Tủ lạnh'];

    public const MAP_EMBED_ERROR = 'Mã nhúng không hợp lệ — hãy dán nguyên đoạn từ Google Maps (Chia sẻ → Nhúng bản đồ).';

    /**
     * @return array{categorySlug: string, title: string, address: string, price: int|float|null, attributes: array<string, mixed>}
     */
    public static function payload(Request $request, ?Property $editing = null): array
    {
        $category = in_array($request->input('categorySlug'), ['tro', 'nha', 'dat'], true)
            ? $request->input('categorySlug') : 'tro';
        $transaction = $category === 'tro' ? 'rent' : ($request->input('transaction') === 'sale' ? 'sale' : 'rent');
        $length = self::numericOrNull($request->input('length'));
        $width = self::numericOrNull($request->input('width'));

        $attributes = [
            'transaction' => $transaction,
            'ward' => Input::text($request->input('ward')),
            'length' => $length,
            'width' => $width,
            'mapEmbedUrl' => self::extractGoogleMapsEmbedSrc(Input::text($request->input('mapEmbedInput'))),
            'area' => $length !== null && $width !== null ? self::toFixed2($length * $width) : null,
            'description' => Input::text($request->input('description')),
            'amenities' => self::amenities($request, $editing),
        ];
        if ($category !== 'dat') {
            $attributes['bedrooms'] = self::numericOrNull($request->input('bedrooms'));
            $attributes['bathrooms'] = self::numericOrNull($request->input('bathrooms'));
        }
        if ($category === 'nha' && $transaction === 'rent') {
            $attributes['houseType'] = $request->input('houseType') === 'lau' ? 'lau' : 'tret';
        }
        if ($category === 'tro') {
            $rooms = self::rooms($request->input('rooms'));
            if ($rooms !== []) {
                $attributes['rooms'] = $rooms;
            }
        }
        $coverUrl = trim(Input::text($request->input('coverUrl')));
        if ($coverUrl !== '') {
            $attributes['image'] = $coverUrl;
        }

        $price = $request->input('price');

        return [
            'categorySlug' => $category,
            'title' => trim(Input::text($request->input('title'))),
            'address' => trim(Input::text($request->input('address'))),
            // Number(form.price || 0); NaN became null in JSON.stringify.
            'price' => $price === null || $price === '' ? 0 : self::jsNumber($price),
            'attributes' => $attributes,
        ];
    }

    /** CreatePropertyRequest / UpdatePropertyRequest bean validation, on the payload React would have sent. */
    public static function validate(array $payload): void
    {
        Validator::make($payload, [
            'categorySlug' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            // properties.price is DECIMAL(19,2): a larger value made MySQL fail with a 500.
            'price' => ['required', 'numeric', 'min:0', 'max:99999999999999999'],
        ], [
            'categorySlug.max' => 'categorySlug không được vượt quá 100 ký tự',
            'title.required' => 'Vui lòng nhập tiêu đề',
            'title.max' => 'Tiêu đề không được vượt quá 255 ký tự',
            'address.required' => 'Vui lòng nhập địa chỉ',
            'address.max' => 'Địa chỉ không được vượt quá 500 ký tự',
            'price.required' => 'Vui lòng nhập giá',
            'price.numeric' => 'Vui lòng nhập giá',
            'price.min' => 'Giá không được nhỏ hơn 0',
            'price.max' => 'Giá không được vượt quá 99.999.999.999.999.999',
        ])->validate();
    }

    /** The src of a pasted Google Maps <iframe>, or null when it is missing or not a google.com host. */
    public static function extractGoogleMapsEmbedSrc(string $pastedHtml): ?string
    {
        if (preg_match('/src=["\']([^"\']+)["\']/i', $pastedHtml, $match) !== 1) {
            return null;
        }

        return ListingView::googleMapsEmbedUrl($match[1]);
    }

    /** JavaScript Number(value) for a form string: null for "", NaN and infinities. */
    public static function numericOrNull(mixed $value): int|float|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::jsNumber($value);
    }

    private static function jsNumber(mixed $value): int|float|null
    {
        if (is_bool($value) || is_array($value)) {
            return null;
        }
        $text = trim((string) $value);
        if ($text === '') {
            return 0;
        }
        if (! is_numeric($text)) {
            return null;
        }
        $number = (float) $text;
        if (! is_finite($number)) {
            return null;
        }

        return self::jsonNumber($number);
    }

    /** Number((length * width).toFixed(2)): ties round up, as toFixed does. */
    private static function toFixed2(int|float $value): int|float
    {
        $scaled = $value * 100;
        $fixed = $scaled - floor($scaled) === 0.5
            ? ceil($scaled) / 100
            : (float) sprintf('%.2f', $value);

        return self::jsonNumber($fixed);
    }

    /** A JavaScript number serialises without ".0", so integral values become PHP ints. */
    private static function jsonNumber(float $number): int|float
    {
        return floor($number) === $number && abs($number) < 9_007_199_254_740_992 ? (int) $number : $number;
    }

    /** @return list<array{label: string, price: int|float, available: bool}> */
    private static function rooms(mixed $rooms): array
    {
        if (! is_array($rooms)) {
            return [];
        }
        $valid = [];
        foreach ($rooms as $room) {
            $label = is_array($room) ? trim(Input::text($room['label'] ?? '')) : '';
            if ($label === '') {
                continue;
            }
            $valid[] = [
                'label' => $label,
                'price' => self::numericOrNull($room['price'] ?? null) ?? 0,
                'available' => ($room['available'] ?? '0') === '1',
            ];
        }

        return $valid;
    }

    /**
     * React toggled amenities in a state array that started from the listing's own list, so values
     * outside the seven checkboxes survived and new ones were appended. A form post has no click
     * order, so new ones follow the checkbox order.
     *
     * @return list<string>
     */
    private static function amenities(Request $request, ?Property $editing): array
    {
        $checked = array_values(array_filter(
            (array) $request->input('amenities', []),
            fn ($value) => is_string($value) && in_array($value, self::AMENITIES, true),
        ));
        $previous = $editing === null ? [] : ListingView::from($editing)->amenities;

        $result = array_values(array_filter(
            $previous,
            fn ($value) => ! in_array($value, self::AMENITIES, true) || in_array($value, $checked, true),
        ));
        foreach (self::AMENITIES as $amenity) {
            if (in_array($amenity, $checked, true) && ! in_array($amenity, $result, true)) {
                $result[] = $amenity;
            }
        }

        return $result;
    }
}
