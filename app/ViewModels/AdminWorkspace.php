<?php

namespace App\ViewModels;

use App\Enums\AppointmentStatus;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Models\ViewingAppointment;
use App\Services\Booking\BookingService;
use App\Services\Property\PageRequest;
use App\Services\Property\PropertySearchService;
use App\Services\User\ProfileService;
use App\Support\Dashboard\ChartData;
use App\Support\Dashboard\DateRange;
use App\Support\Format\ViDate;
use App\Support\Locations;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * State and derived numbers of admin/AdminDashboard.jsx and its sections. React asked for size=1000
 * on every list, which Spring capped at 50, so rows past the first 50 were missing from every list,
 * count and chart; here every row is loaded.
 */
class AdminWorkspace
{
    public const TITLES = [
        'overview' => 'Tổng quan',
        'brokers' => 'Quản lý môi giới',
        'properties' => 'Quản lý tin đăng',
        'viewings' => 'Giao dịch',
        'reports' => 'Báo cáo & Thống kê',
        'audit' => 'Nhật ký hoạt động',
    ];

    public const PROPERTY_STATUS_FILTERS = [
        'AVAILABLE' => 'Đang hiển thị',
        'RENTED' => 'Đã thuê',
        'SOLD' => 'Đã bán',
        'HIDDEN' => 'Đã gỡ / tạm ẩn',
    ];

    public const AUDIT_ACTION_LABELS = [
        'CREATE_BROKER' => 'Cấp tài khoản môi giới',
        'LOCK_USER' => 'Khóa tài khoản',
        'UNLOCK_USER' => 'Mở khóa tài khoản',
        'UPDATE_PROPERTY_STATUS' => 'Đổi trạng thái bài đăng',
        'HIDE_PROPERTY' => 'Gỡ bài đăng',
        'UPDATE_VIEWING_STATUS' => 'Đổi trạng thái lịch hẹn',
    ];

    /**
     * @param  list<User>  $users
     * @param  list<User>  $brokers
     * @param  list<ListingView>  $properties
     * @param  list<ViewingAppointment>  $viewings
     */
    public function __construct(
        public readonly User $admin,
        public readonly array $users,
        public readonly array $brokers,
        public readonly array $properties,
        public readonly array $viewings,
        public readonly ?string $loadError,
    ) {
    }

    /** loadAll(): the four lists load together; if one fails all stay empty and the error is shown. */
    public static function load(User $admin): self
    {
        try {
            $profiles = app(ProfileService::class);
            $search = app(PropertySearchService::class);
            $bookings = app(BookingService::class);
            $users = PageRequest::all(fn (PageRequest $page) => $profiles->listUsers(null, null, $page));
            $brokers = PageRequest::all(fn (PageRequest $page) => $profiles->listBrokers(null, null, $page));
            $properties = array_map(
                fn ($property) => ListingView::from($property),
                PageRequest::all(fn (PageRequest $page) => $search->adminList(
                    ['page' => [(string) $page->page], 'size' => [(string) $page->size]],
                    $page->size,
                )),
            );
            $viewings = PageRequest::all(fn (PageRequest $page) => $bookings->listAll(null, null, $page));
        } catch (BusinessException $exception) {
            return new self($admin, [], [], [], [], $exception->getMessage() ?: 'Không tải được dashboard admin.');
        }

        return new self($admin, $users, $brokers, $properties, $viewings, null);
    }

    public static function subtitle(string $section, string $monthLabel): string
    {
        return match ($section) {
            'overview' => 'Toàn cảnh hoạt động nền tảng TraVinh Shelter trong tháng '.$monthLabel.'.',
            'brokers' => 'Quản lý đội ngũ môi giới và cấp quyền làm việc.',
            'properties' => 'Xem, gỡ hoặc khôi phục tin đăng vi phạm trong hệ thống.',
            'viewings' => 'Kiểm tra giao dịch/lịch hẹn xem bất động sản từ khách hàng.',
            'reports' => 'Theo dõi KPI, biểu đồ 3D và hiệu suất vận hành.',
            'audit' => 'Theo dõi các thay đổi quan trọng trong hệ thống.',
            default => 'Toàn cảnh hoạt động nền tảng.',
        };
    }

    public function initials(): string
    {
        return BrokerWorkspace::initialsFor($this->admin->email, 'AD');
    }

    /** buildAdminNotifications(): "tin chờ duyệt" never appears, PENDING is not a real listing status. */
    public function notifications(): array
    {
        $items = [];
        $pendingPosts = count(array_filter($this->properties, fn (ListingView $p) => $p->rawStatus === 'PENDING'));
        $pendingViewings = count(array_filter($this->viewings, fn ($v) => $v->status === AppointmentStatus::PENDING));
        $locked = $this->lockedCount();
        if ($pendingPosts > 0) {
            $items[] = ['icon' => 'Clock', 'text' => $pendingPosts.' tin chờ duyệt', 'href' => route('admin.properties', ['status' => 'PENDING']), 'tone' => 'warning'];
        }
        if ($pendingViewings > 0) {
            $items[] = ['icon' => 'Calendar', 'text' => $pendingViewings.' lịch hẹn chờ xác nhận', 'href' => route('admin.viewings'), 'tone' => 'warning'];
        }
        if ($locked > 0) {
            $items[] = ['icon' => 'Lock', 'text' => $locked.' tài khoản đang bị khóa', 'href' => null, 'tone' => 'muted'];
        }

        return $items;
    }

    /**
     * Listings created in the range, in the ward and category (both 'all' for no filter).
     *
     * @return list<ListingView>
     */
    public function filterProperties(?DateRange $range, string $ward, string $category): array
    {
        return array_values(array_filter($this->properties, fn (ListingView $p) => ($range === null || $range->contains($p->createdAt))
            && ($ward === Locations::ALL || $p->ward === $ward)
            && ($category === Locations::ALL || $p->category === $category)));
    }

    /** Everything OverviewSection.jsx shows for the filters. */
    public function overview(DateRange $range, string $ward, string $category, ?CarbonImmutable $now = null): array
    {
        $now ??= ViDate::now();
        $filtered = $this->filterProperties($range, $ward, $category);
        $previousRange = $range->previous();
        $previous = $previousRange ? $this->filterProperties($previousRange, $ward, $category) : null;
        $filteredViewings = array_values(array_filter(
            $this->viewings,
            fn ($v) => $range->contains($v->created_at ?? $v->requested_at),
        ));
        $activeBrokers = count(array_filter($this->brokers, fn (User $b) => $b->status === null || $b->status === UserStatus::ACTIVE));
        $confirmedThisMonth = count(array_filter($this->viewings, fn ($v) => $v->status === AppointmentStatus::CONFIRMED
            && self::sameMonth($v->created_at ?? $v->requested_at, $now)));
        $delta = $previous === null ? null : DateRange::percentDelta(count($filtered), count($previous));

        $activity = ChartData::rollingMonths($now);
        foreach ($this->properties as $property) {
            ChartData::addToMonth($activity, $property->createdAt, 'current', $now);
        }
        foreach ($this->viewings as $viewing) {
            if ($viewing->status === AppointmentStatus::CONFIRMED) {
                ChartData::addToMonth($activity, $viewing->requested_at ?? $viewing->created_at, 'previous', $now);
            }
        }

        return [
            'kpis' => [
                ['icon' => 'Users', 'title' => 'Tổng số người dùng', 'value' => count($this->users), 'tone' => 'navy', 'href' => null],
                ['icon' => 'IdCard', 'title' => 'Môi giới hoạt động', 'value' => $activeBrokers, 'tone' => 'green', 'href' => route('admin.brokers')],
                ['icon' => 'CalendarCheck', 'title' => 'Lịch hẹn xác nhận tháng này', 'value' => $confirmedThisMonth, 'tone' => 'green', 'href' => null],
            ],
            'filteredCount' => count($filtered),
            'trend' => $delta === null ? null : [
                'value' => ($delta >= 0 ? '+' : '-').abs($delta).'%',
                'direction' => $delta >= 0 ? 'up' : 'down',
            ],
            'sparkline' => ChartData::dailyCounts($filtered, fn (ListingView $p) => $p->createdAt, 7, $now),
            'categories' => array_map(fn (array $c) => [
                'label' => $c['label'],
                'value' => count(array_filter($filtered, fn (ListingView $p) => $p->category === $c['slug'])),
            ], Locations::CATEGORIES),
            'activity' => ChartData::trimLeadingEmpty($activity),
            'auditItems' => array_slice($this->auditItems($filtered, $filteredViewings, $now), 0, 5),
            'system' => [
                'Tổng bài đăng' => count($this->properties),
                'Bài đăng đang hiển thị' => count(array_filter($filtered, fn (ListingView $p) => $p->rawStatus === 'AVAILABLE')),
                'Môi giới được cấp' => count($this->brokers),
                'Lịch hẹn chờ' => count(array_filter($this->viewings, fn ($v) => $v->status === AppointmentStatus::PENDING)),
                'Tài khoản bị khóa' => $this->lockedCount(),
            ],
        ];
    }

    /** Everything ReportsSection.jsx shows for the filters. */
    public function reports(DateRange $range, string $ward, string $category, ?CarbonImmutable $now = null): array
    {
        $now ??= ViDate::now();
        $filtered = $this->filterProperties($range, $ward, $category);

        $growth = ChartData::rollingMonths($now);
        foreach ($this->users as $user) {
            ChartData::addToMonth($growth, $user->created_at, 'current', $now);
        }

        $brokerRows = $this->brokerRows();
        $top = array_slice($brokerRows, 0, 6);

        $matrix = [];
        foreach (Locations::WARDS as $wardItem) {
            if ($wardItem['code'] === Locations::ALL) {
                continue;
            }
            $counts = [];
            foreach (ChartData::categoryDensity($filtered, $wardItem['code']) as $item) {
                $counts[$item['slug']] = $item['count'];
            }
            $matrix[] = [
                'code' => $wardItem['code'],
                'label' => str_replace('Phường ', '', $wardItem['label']),
                'counts' => $counts,
                'total' => array_sum($counts),
            ];
        }

        return [
            'growth' => ChartData::trimLeadingEmpty($growth),
            'distribution' => array_map(fn (array $row) => [
                'label' => str_replace('Phường ', '', $row['label']),
                'value' => $row['count'],
            ], ChartData::wardData($filtered, fn (ListingView $p) => $p->ward)),
            'matrix' => $matrix,
            'topBrokers' => $top === [] ? [['label' => 'Chưa có', 'current' => 0, 'previous' => 0]] : array_map(fn (array $row) => [
                'label' => self::shortName($row['name']),
                'current' => $row['listings'],
                'previous' => $row['confirmedViewings'],
            ], $top),
            'brokerRows' => array_slice($brokerRows, 0, 5),
        ];
    }

    /**
     * buildBrokerRows(): every broker with its listings (matched by id or email) and confirmed
     * viewings, most active first.
     *
     * @return list<array{id: string, name: string, status: ?string, listings: int, performance: int, confirmedViewings: int, activityScore: int}>
     */
    public function brokerRows(): array
    {
        $rows = array_map(function (User $broker) {
            $owned = array_values(array_filter($this->properties, fn (ListingView $p) => ($p->broker['id'] ?? null) === $broker->id
                || ($p->broker['email'] ?? null) === $broker->email));
            $ids = array_map(fn (ListingView $p) => $p->id, $owned);
            $closed = count(array_filter($owned, fn (ListingView $p) => in_array($p->rawStatus, ['SOLD', 'RENTED'], true)));
            $confirmed = count(array_filter($this->viewings, fn ($v) => $v->status === AppointmentStatus::CONFIRMED
                && in_array($v->property_id, $ids, true)));

            return [
                'id' => $broker->id,
                'name' => $broker->full_name ?: ($broker->username ?: ($broker->email ?: 'Môi giới')),
                'status' => $broker->status?->value,
                'listings' => count($owned),
                'performance' => min(100, ChartData::jsRound($closed / max(1, count($owned)) * 100)),
                'confirmedViewings' => $confirmed,
                'activityScore' => count($owned) + $confirmed,
            ];
        }, $this->brokers);
        usort($rows, fn ($a, $b) => ($b['activityScore'] <=> $a['activityScore']) ?: ($b['listings'] <=> $a['listings']));

        return $rows;
    }

    /** propertyLookup of ViewingsSection.jsx: id => title and broker of the loaded listings. */
    public function propertyLookup(): array
    {
        $lookup = [];
        foreach ($this->properties as $property) {
            $lookup[$property->id] = ['title' => $property->title, 'broker' => $property->broker];
        }

        return $lookup;
    }

    /** shortName(): "Nguyễn Văn An" => "N.V.An". */
    public static function shortName(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) ($name ?: 'MG')));
        if (count($parts) <= 1) {
            return $parts[0] !== '' ? $parts[0] : (string) $name;
        }
        $initials = implode('.', array_map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)), array_slice($parts, 0, -1)));

        return $initials.'.'.end($parts);
    }

    private function lockedCount(): int
    {
        return count(array_filter($this->users, fn (User $u) => $u->status === UserStatus::LOCKED));
    }

    /**
     * buildAuditItems(): the "Log hoạt động hệ thống" panel, built from the data rather than the
     * audit log. Viewings and users have no updatedAt in the API, so their first date is used.
     */
    private function auditItems(array $properties, array $viewings, CarbonImmutable $now): array
    {
        $items = [];
        foreach (array_slice($properties, 0, 4) as $property) {
            $items[] = [
                'title' => 'Cập nhật tin đăng: '.$property->title,
                'description' => $property->statusLabel,
                'date' => $property->updatedAt ?? $property->createdAt,
            ];
        }
        foreach (array_slice($viewings, 0, 3) as $viewing) {
            $items[] = [
                'title' => 'Lịch hẹn: '.($viewing->visitor_name ?: 'Khách hàng'),
                'description' => $viewing->status?->value ?? 'PENDING',
                'date' => $viewing->requested_at ?? $viewing->created_at,
            ];
        }
        foreach (array_slice($this->users, 0, 2) as $user) {
            $items[] = [
                'title' => 'Tài khoản: '.($user->full_name ?: $user->email),
                'description' => $user->status === UserStatus::ACTIVE ? 'Đang hoạt động' : 'Tạm khóa',
                'date' => $user->created_at ?? $now,
            ];
        }
        // new Date(b) - new Date(a); a missing date is NaN, which leaves the pair where it was.
        usort($items, function ($a, $b) {
            if ($a['date'] === null || $b['date'] === null) {
                return 0;
            }

            return $b['date'] <=> $a['date'];
        });

        return $items;
    }

    private static function sameMonth(?DateTimeInterface $value, CarbonImmutable $now): bool
    {
        $date = $value === null ? $now : ViDate::local($value);

        return $date->format('Y-m') === $now->setTimezone(ViDate::ZONE)->format('Y-m');
    }
}
