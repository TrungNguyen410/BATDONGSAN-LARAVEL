<?php

namespace App\ViewModels;

use App\Models\Property;
use App\Support\Format\ViNumber;
use Carbon\CarbonImmutable;
use App\Support\Locations;

/**
 * Port of normalizeProperty() in frontend-react/src/services/api.js plus the display rules of
 * PropertyCard.jsx. The defaults (status label, broker fallbacks, "Đang cập nhật") are the React ones.
 */
class ListingView
{
    private const STATUS_LABELS = [
        'AVAILABLE' => 'Đang hiển thị',
        'PENDING' => 'Chờ duyệt',
        'RENTED' => 'Đã thuê',
        'SOLD' => 'Đã bán',
        'HIDDEN' => 'Đã ẩn',
    ];

    private const CARD_CATEGORY_LABELS = ['tro' => 'Trọ', 'nha' => 'Nhà', 'dat' => 'Đất'];

    private const CLOSED_STATUS_LABELS = ['Đã bán', 'Đã thuê'];

    private const UNKNOWN = 'Đang cập nhật';

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $amenities
     * @param  list<array<string, mixed>>  $rooms
     * @param  array<string, string>  $broker
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $address,
        public readonly string $ward,
        public readonly string $category,
        public readonly string $transaction,
        public readonly string $houseType,
        public readonly float $rawPrice,
        public readonly string $priceLabel,
        public readonly string $rawStatus,
        public readonly string $statusLabel,
        public readonly float $area,
        public readonly float $length,
        public readonly float $width,
        public readonly float $bedrooms,
        public readonly float $bathrooms,
        public readonly string $direction,
        public readonly string $legal,
        public readonly ?string $mapEmbedUrl,
        public readonly string $image,
        public readonly string $description,
        public readonly array $amenities,
        public readonly ?array $costs,
        public readonly ?array $conditions,
        public readonly array $rooms,
        public readonly array $attributes,
        public readonly array $broker,
        public readonly ?CarbonImmutable $createdAt = null,
        public readonly ?CarbonImmutable $updatedAt = null,
    ) {
    }

    public static function from(Property $property): self
    {
        $attributes = is_array($property->attributes) ? $property->attributes : [];
        $price = (float) $property->price;
        $categorySlug = $property->category?->slug ?: 'nha';
        $transaction = self::truthyString($attributes['transaction'] ?? null)
            ?? ($categorySlug === 'tro' ? 'rent' : 'sale');
        $status = $property->status?->value;
        $broker = $property->broker;

        return new self(
            id: $property->id,
            title: (string) $property->title,
            address: (string) $property->address,
            ward: self::truthyString($attributes['ward'] ?? null) ?? Locations::ALL,
            category: $categorySlug,
            transaction: $transaction,
            houseType: self::truthyString($attributes['houseType'] ?? null) ?? '',
            rawPrice: $price,
            priceLabel: self::formatPrice($price, $categorySlug, $transaction),
            rawStatus: $status ?: 'AVAILABLE',
            statusLabel: self::statusLabel($status),
            area: self::number($attributes['area'] ?? null),
            length: self::number($attributes['length'] ?? null),
            width: self::number($attributes['width'] ?? null),
            bedrooms: self::number($attributes['bedrooms'] ?? null),
            bathrooms: self::number($attributes['bathrooms'] ?? null),
            direction: self::truthyString($attributes['direction'] ?? null) ?? self::UNKNOWN,
            legal: self::truthyString($attributes['legal'] ?? null) ?? self::UNKNOWN,
            mapEmbedUrl: self::googleMapsEmbedUrl($attributes['mapEmbedUrl'] ?? null),
            // No stock-photo stand-ins: a listing without a photo shows the card's "Chưa có ảnh" frame.
            image: self::truthyString($attributes['image'] ?? null) ?? '',
            description: self::truthyString($attributes['description'] ?? null)
                ?? 'Thông tin chi tiết đang được cập nhật.',
            amenities: array_values(array_filter(
                is_array($attributes['amenities'] ?? null) && array_is_list($attributes['amenities'])
                    ? $attributes['amenities'] : [],
                'is_string',
            )),
            costs: self::objectOrNull($attributes['costs'] ?? null),
            conditions: self::objectOrNull($attributes['conditions'] ?? null),
            rooms: is_array($attributes['rooms'] ?? null) && array_is_list($attributes['rooms'])
                ? array_values(array_filter($attributes['rooms'], 'is_array'))
                : [],
            attributes: $attributes,
            broker: [
                'id' => (string) ($broker?->id ?? ''),
                'name' => self::truthyString($broker?->full_name) ?? 'Môi giới Công Tín Land',
                'phone' => self::truthyString($broker?->phone) ?? '02943999888',
                'email' => self::truthyString($broker?->email) ?? 'support@congtinland.vn',
                'avatarUrl' => self::truthyString($broker?->avatar_url) ?? '',
                'facebook' => self::truthyString($broker?->facebook_url) ?? '',
                'tiktok' => self::truthyString($broker?->tiktok_url) ?? '',
            ],
            createdAt: $property->created_at === null ? null : CarbonImmutable::instance($property->created_at),
            updatedAt: $property->updated_at === null ? null : CarbonImmutable::instance($property->updated_at),
        );
    }

    public static function statusLabel(?string $status): string
    {
        if ($status === null || $status === '') {
            return 'Đang hiển thị';
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function formatPrice(float $price, string $categorySlug, string $transaction): string
    {
        if (! is_finite($price) || $price <= 0) {
            return 'Liên hệ';
        }
        if ($categorySlug === 'tro' || $transaction === 'rent' || $price < 100_000_000) {
            return ViNumber::format($price / 1_000_000, 1).' Triệu / tháng';
        }
        if ($price >= 1_000_000_000) {
            return ViNumber::format($price / 1_000_000_000, 1).' Tỷ';
        }

        return ViNumber::format(self::jsRound($price / 1_000_000), 0).' Triệu';
    }

    /** RoomList.jsx formatRoomPrice(). */
    public static function formatRoomPrice(mixed $price): string
    {
        $value = is_numeric($price) ? (float) $price : 0.0;
        if ($value <= 0) {
            return 'Liên hệ';
        }
        if ($value >= 1_000_000) {
            return ViNumber::format($value / 1_000_000, 1).' triệu/tháng';
        }

        return ViNumber::format($value).'đ/tháng';
    }

    // --- Card (PropertyCard.jsx) ---

    public function cardCategoryLabel(): ?string
    {
        return self::CARD_CATEGORY_LABELS[$this->category] ?? null;
    }

    /** Listings no longer on offer get a dim overlay instead of a badge. */
    public function closedLabel(): ?string
    {
        return in_array($this->statusLabel, self::CLOSED_STATUS_LABELS, true) ? $this->statusLabel : null;
    }

    public function place(): string
    {
        return $this->ward !== '' && $this->ward !== Locations::ALL
            ? Locations::wardLabel($this->ward)
            : $this->address;
    }

    /** A trọ listing with per-room prices shows the honest range instead of one number. */
    public function cardPriceLabel(): string
    {
        if ($this->rooms !== []) {
            $prices = array_values(array_filter(
                array_map(fn (array $room) => is_numeric($room['price'] ?? null) ? (float) $room['price'] : 0.0, $this->rooms),
                fn (float $price) => $price > 0,
            ));
            if ($prices !== []) {
                $min = ViNumber::format(min($prices) / 1_000_000, 1);
                $max = ViNumber::format(max($prices) / 1_000_000, 1);

                return min($prices) === max($prices)
                    ? $min.' triệu/tháng'
                    : $min.' – '.$max.' triệu/tháng';
            }
        }

        return $this->priceLabel;
    }

    /** @return list<array{icon: string, text: string}> */
    public function facts(): array
    {
        $facts = [];
        if ($this->area > 0) {
            $facts[] = ['icon' => 'Maximize2', 'text' => ViNumber::plain($this->area).'m²'];
        }
        if ($this->bedrooms > 0) {
            $facts[] = ['icon' => 'Bed', 'text' => ViNumber::plain($this->bedrooms).' PN'];
        }
        if ($this->bathrooms > 0) {
            $facts[] = ['icon' => 'Bath', 'text' => ViNumber::plain($this->bathrooms).' WC'];
        }
        if ($this->rooms !== []) {
            $available = count(array_filter($this->rooms, fn (array $room) => ! empty($room['available'])));
            $facts[] = [
                'icon' => 'BedDouble',
                'text' => $available > 0 ? 'Còn '.$available.' phòng' : 'Hết phòng trống',
            ];
        }

        return $facts;
    }

    // --- Helpers ---

    /** JavaScript `value || fallback` for a value that should be a string. */
    private static function truthyString(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === false || $value === 0 || $value === 0.0) {
            return null;
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /** JavaScript Number(value || 0), with NaN treated as 0 (the cards only show values > 0). */
    private static function number(mixed $value): float
    {
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }

        return 0.0;
    }

    /** @return array<string, mixed>|null */
    private static function objectOrNull(mixed $value): ?array
    {
        return is_array($value) && ! array_is_list($value) ? $value : null;
    }

    /**
     * Port of utils/googleMapsEmbed.js: only https URLs on google.com or *.google.com hosts.
     * React refused javascript: URLs on its own; Blade writes the value straight into <iframe src>.
     */
    public static function googleMapsEmbedUrl(mixed $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }
        $parts = parse_url($url);
        $host = is_array($parts) ? strtolower($parts['host'] ?? '') : '';
        $scheme = is_array($parts) ? strtolower($parts['scheme'] ?? '') : '';
        if ($scheme !== 'https' || $host === '') {
            return null;
        }

        return $host === 'google.com' || str_ends_with($host, '.google.com') ? $url : null;
    }

    private static function jsRound(float $value): float
    {
        return floor($value + 0.5);
    }
}
