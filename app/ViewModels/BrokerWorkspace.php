<?php

namespace App\ViewModels;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Models\ViewingAppointment;
use App\Services\Booking\BookingService;
use App\Services\Property\PageRequest;
use App\Services\Property\PropertyWriteService;
use App\Support\Dashboard\ChartData;
use App\Support\Dashboard\DateRange;
use App\Support\Format\ViDate;
use App\Support\Locations;
use Carbon\CarbonImmutable;

/**
 * State and derived numbers of BrokerDashboard.jsx. React asked for /properties/mine?size=100, which
 * Spring capped at 50, so listings past the first 50 vanished; here every listing is loaded.
 */
class BrokerWorkspace
{
    public const STATUS_TABS = [
        'AVAILABLE' => 'Đang hoạt động',
        'SOLD' => 'Đã bán',
        'RENTED' => 'Đã thuê',
        'HIDDEN' => 'Đã ẩn',
    ];

    public const TITLES = [
        'dashboard' => 'Bảng điều khiển',
        'properties' => 'Tin đăng của tôi',
        'viewings' => 'Lịch hẹn xem',
        'settings' => 'Cài đặt',
    ];

    /**
     * @param  list<ListingView>  $listings
     * @param  list<ViewingAppointment>  $viewings
     */
    public function __construct(
        public readonly User $user,
        public readonly ?User $profile,
        public readonly array $listings,
        public readonly array $viewings,
        public readonly ?string $loadError,
    ) {
    }

    /**
     * Profile and listings load together (Promise.all): if either fails, neither is shown and the
     * error replaces them. Viewings load on their own and fall back to an empty list.
     */
    public static function load(User $user, bool $withViewings): self
    {
        $profile = null;
        $listings = [];
        $error = null;
        try {
            $profile = User::find($user->id) ?? throw BusinessException::notFound('Không tìm thấy người dùng');
            $properties = app(PropertyWriteService::class);
            $listings = array_map(
                fn ($property) => ListingView::from($property),
                PageRequest::all(fn (PageRequest $page) => $properties->mine($user->id, $page)),
            );
        } catch (BusinessException $exception) {
            $profile = null;
            $listings = [];
            $error = $exception->getMessage() ?: 'Không tải được dashboard môi giới.';
        }

        $viewings = [];
        if ($withViewings) {
            try {
                $viewings = app(BookingService::class)->listForBroker($user->id)->all();
            } catch (BusinessException) {
                $viewings = [];
            }
        }

        return new self($user, $profile, $listings, $viewings, $error);
    }

    public function profileReady(): bool
    {
        return trim((string) $this->profile?->full_name) !== '' && trim((string) $this->profile?->phone) !== '';
    }

    public function displayName(): string
    {
        return $this->profile?->full_name ?: ($this->user->full_name ?: 'Môi giới');
    }

    public function initials(): string
    {
        return self::initialsFor($this->profile?->full_name ?: ($this->user->full_name ?: $this->user->email), 'MG');
    }

    /** @return list<array{icon: string, text: string, href: string, tone: string}> */
    public function notifications(): array
    {
        $items = [];
        $pendingListings = count(array_filter($this->listings, [self::class, 'isPendingListing']));
        $pendingViewings = count(array_filter($this->viewings, fn ($v) => $v->status === AppointmentStatus::PENDING));
        if ($pendingListings > 0) {
            $items[] = ['icon' => 'Clock', 'text' => $pendingListings.' tin chờ duyệt', 'href' => route('broker.properties'), 'tone' => 'warning'];
        }
        if ($pendingViewings > 0) {
            $items[] = ['icon' => 'Calendar', 'text' => $pendingViewings.' lịch hẹn chờ xác nhận', 'href' => route('broker.viewings'), 'tone' => 'warning'];
        }

        return $items;
    }

    /** Everything the "Bảng điều khiển" section shows, for the selected date range. */
    public function overview(DateRange $range, ?CarbonImmutable $now = null): array
    {
        $now ??= ViDate::now();
        $ranged = array_values(array_filter($this->listings, fn (ListingView $l) => $range->contains($l->createdAt)));
        $unbounded = ! $range->bounded();
        $all = count($this->listings);
        $active = count(array_filter($this->listings, [self::class, 'isAvailableListing']));
        $rangedActive = array_values(array_filter($ranged, [self::class, 'isAvailableListing']));
        // Falls back to the unfiltered totals only for "Tất cả"; a bounded range that matches nothing shows 0.
        $stats = [
            'total' => count($ranged) ?: ($unbounded ? $all : 0),
            'active' => count($rangedActive) ?: ($unbounded ? $active : 0),
            'pending' => count(array_filter($ranged, [self::class, 'isPendingListing'])),
        ];

        $previous = $range->previous();
        $delta = null;
        if ($previous !== null) {
            $previousActive = array_filter(
                $this->listings,
                fn (ListingView $l) => $previous->contains($l->createdAt) && self::isAvailableListing($l),
            );
            $delta = DateRange::percentDelta($stats['active'], count($previousActive));
        }

        $confirmedThisMonth = count(array_filter($this->viewings, function (ViewingAppointment $viewing) use ($now) {
            $date = $viewing->requested_at ?? $viewing->created_at;

            return $viewing->status === AppointmentStatus::CONFIRMED
                && $date !== null
                && ViDate::local($date)->format('Y-m') === $now->format('Y-m');
        }));

        return [
            'monthLabel' => ViDate::monthYear($now),
            'stats' => $stats,
            'trend' => self::trendFor($delta),
            'sparkline' => ChartData::dailyCounts($rangedActive, fn (ListingView $l) => $l->createdAt, 7, $now),
            'confirmedThisMonth' => $confirmedThisMonth,
            'activity' => $this->dailyActivity($now),
            'wardChart' => array_map(
                fn ($ward) => ['label' => str_replace('Phường ', '', $ward['label']), 'value' => $ward['count']],
                ChartData::wardData($ranged, fn (ListingView $l) => $l->ward),
            ),
            'managedTypes' => array_map(
                fn ($category) => [
                    'label' => $category['label'],
                    'value' => count(array_filter($ranged, fn (ListingView $l) => $l->category === $category['slug'])),
                ],
                Locations::CATEGORIES,
            ),
            'upcoming' => array_slice($this->viewings, 0, 4),
            'recent' => array_slice($ranged, 0, 4),
        ];
    }

    /** @return list<ListingView> */
    public function matching(string $query): array
    {
        $needle = mb_strtolower(trim($query));
        if ($needle === '') {
            return $this->listings;
        }

        return array_values(array_filter($this->listings, function (ListingView $listing) use ($needle) {
            foreach ([$listing->title, $listing->address, $listing->priceLabel, $listing->statusLabel,
                $listing->rawStatus, self::categoryLabel($listing->category)] as $value) {
                if (str_contains(mb_strtolower($value), $needle)) {
                    return true;
                }
            }

            return false;
        }));
    }

    /** @return list<ListingView> */
    public static function withStatus(array $listings, string $status): array
    {
        return array_values(array_filter($listings, fn (ListingView $l) => $status === 'AVAILABLE'
            ? self::isAvailableListing($l)
            : $l->rawStatus === $status));
    }

    public static function isAvailableListing(ListingView $listing): bool
    {
        return $listing->rawStatus === 'AVAILABLE' || str_contains(mb_strtolower($listing->statusLabel), 'hiển thị');
    }

    public static function isPendingListing(ListingView $listing): bool
    {
        $status = mb_strtolower($listing->rawStatus ?: $listing->statusLabel);

        return str_contains($status, 'pending') || str_contains($status, 'chờ') || str_contains($status, 'duyệt');
    }

    public static function statusTone(ListingView $listing): string
    {
        return match (true) {
            self::isAvailableListing($listing) => 'success',
            self::isPendingListing($listing) => 'warning',
            in_array($listing->rawStatus, ['SOLD', 'RENTED'], true) => 'info',
            default => 'muted',
        };
    }

    public static function categoryLabel(string $category): string
    {
        return match ($category) {
            'tro' => 'Trọ',
            'dat', 'land' => 'Đất',
            'nha', 'house' => 'Nhà',
            'apartment' => 'Căn hộ',
            default => $category === '' ? 'Khác' : $category,
        };
    }

    public static function subtitle(string $section, string $monthLabel): string
    {
        return match ($section) {
            'dashboard' => 'Hiệu suất tin đăng và khách hàng quan tâm trong tháng '.$monthLabel.'.',
            'properties' => 'Tạo, chỉnh sửa và theo dõi trạng thái tin bất động sản.',
            'viewings' => 'Theo dõi yêu cầu xem nhà và cập nhật lịch hẹn.',
            'settings' => 'Quản lý thông tin liên hệ hiển thị trên các tin đăng.',
            default => 'Tổng quan hoạt động môi giới.',
        };
    }

    /** initialsFor(): the part before "@" of an email is split on . _ -, a name on spaces. */
    public static function initialsFor(?string $value, string $fallback): string
    {
        $source = trim((string) ($value ?: $fallback));
        $words = str_contains($source, '@')
            ? preg_split('/[._-]/', explode('@', $source)[0])
            : preg_split('/\s+/u', $source);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : $fallback;
    }

    /** @return array{value: string, direction: string}|null */
    public static function trendFor(?int $delta): ?array
    {
        return $delta === null ? null : [
            'value' => ($delta >= 0 ? '+' : '').$delta.'%',
            'direction' => $delta >= 0 ? 'up' : 'down',
        ];
    }

    /**
     * buildDailyActivitySeries(): one point per day of the current month, new listings (all of them,
     * not only the selected range) against confirmed viewings.
     *
     * @return list<array{label: string, current: int, previous: int}>
     */
    private function dailyActivity(CarbonImmutable $now): array
    {
        $points = [];
        for ($day = 1; $day <= $now->daysInMonth; $day++) {
            $points[$day] = ['label' => (string) $day, 'current' => 0, 'previous' => 0];
        }
        $month = $now->format('Y-m');
        foreach ($this->listings as $listing) {
            if ($listing->createdAt !== null && ViDate::local($listing->createdAt)->format('Y-m') === $month) {
                $points[ViDate::local($listing->createdAt)->day]['current']++;
            }
        }
        foreach ($this->viewings as $viewing) {
            $date = $viewing->requested_at ?? $viewing->created_at;
            if ($viewing->status === AppointmentStatus::CONFIRMED && $date !== null
                && ViDate::local($date)->format('Y-m') === $month) {
                $points[ViDate::local($date)->day]['previous']++;
            }
        }

        return array_values($points);
    }
}
