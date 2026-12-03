<?php

namespace App\Support\Dashboard;

use App\Support\Format\ViDate;
use App\Support\Http\Input;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\Request;

/** Port of utils/dateRange.js and the DateRangeFilter preset pills (state kept in the query string). */
class DateRange
{
    public const PRESETS = [
        'all' => 'Tất cả',
        '7d' => '7 ngày',
        '30d' => '30 ngày',
        'quarter' => 'Quý này',
        'custom' => 'Tùy chọn',
    ];

    private const DAY_SECONDS = 86_400;

    public function __construct(
        public readonly string $preset,
        public readonly string $customFrom,
        public readonly string $customTo,
        public readonly ?CarbonImmutable $from,
        public readonly ?CarbonImmutable $to,
    ) {
    }

    public static function fromRequest(Request $request, ?CarbonImmutable $now = null): self
    {
        $preset = Input::text($request->query('range'), 'all');

        return self::resolve(
            array_key_exists($preset, self::PRESETS) ? $preset : 'all',
            Input::text($request->query('from')),
            Input::text($request->query('to')),
            $now,
        );
    }

    public static function resolve(string $preset, string $customFrom = '', string $customTo = '', ?CarbonImmutable $now = null): self
    {
        $now ??= ViDate::now();
        [$from, $to] = match ($preset) {
            '7d' => [$now->subSeconds(7 * self::DAY_SECONDS), $now],
            '30d' => [$now->subSeconds(30 * self::DAY_SECONDS), $now],
            'quarter' => [$now->setDate($now->year, intdiv($now->month - 1, 3) * 3 + 1, 1)->startOfDay(), $now],
            'custom' => [self::day($customFrom)?->startOfDay(), self::day($customTo)?->endOfDay()],
            default => [null, null],
        };

        return new self($preset, $customFrom, $customTo, $from, $to);
    }

    public function bounded(): bool
    {
        return $this->from !== null || $this->to !== null;
    }

    /** A missing date only passes an unbounded range. */
    public function contains(?DateTimeInterface $value): bool
    {
        if ($value === null) {
            return ! $this->bounded();
        }
        $time = CarbonImmutable::instance($value);
        if ($this->from !== null && $time->lt($this->from)) {
            return false;
        }

        return ! ($this->to !== null && $time->gt($this->to));
    }

    /** The equally long range just before this one, or null when either end is open. */
    public function previous(): ?self
    {
        if ($this->from === null || $this->to === null) {
            return null;
        }
        $length = $this->to->diffInMicroseconds($this->from, true);

        return new self('custom', '', '', $this->from->subMicroseconds((int) $length), $this->from);
    }

    /** Math.round(((current - previous) / previous) * 100), or null without a previous value. */
    public static function percentDelta(int $current, int $previous): ?int
    {
        if ($previous === 0) {
            return null;
        }

        return (int) floor((($current - $previous) / $previous) * 100 + 0.5);
    }

    /** Query string for a preset pill, keeping the other filters of the page. */
    public function queryFor(string $preset, array $keep = []): array
    {
        $query = array_merge($keep, ['range' => $preset === 'all' ? null : $preset]);
        if ($preset === 'custom') {
            $query['from'] = $this->customFrom === '' ? null : $this->customFrom;
            $query['to'] = $this->customTo === '' ? null : $this->customTo;
        }

        return array_filter($query, fn ($value) => $value !== null && $value !== '');
    }

    private static function day(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, ViDate::ZONE);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
