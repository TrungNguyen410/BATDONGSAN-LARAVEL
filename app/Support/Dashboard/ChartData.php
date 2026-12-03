<?php

namespace App\Support\Dashboard;

use App\Support\Format\ViDate;
use App\Support\Locations;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Data builders of components/Charts.jsx, utils/chartSeries.js and the month buckets of the admin
 * sections. Days and months are calendar days in Vietnam, as the browser computed them.
 */
class ChartData
{
    /**
     * One entry per real ward (all four, even at 0).
     *
     * @return list<array{code: string, label: string, count: int, pct: int}>
     */
    public static function wardData(iterable $items, callable $wardOf): array
    {
        $items = is_array($items) ? $items : iterator_to_array($items, false);
        $total = count($items);
        $rows = [];
        foreach (Locations::WARDS as $ward) {
            if ($ward['code'] === Locations::ALL) {
                continue;
            }
            $count = count(array_filter($items, fn ($item) => $wardOf($item) === $ward['code']));
            $rows[] = [
                'code' => $ward['code'],
                'label' => $ward['label'],
                'count' => $count,
                'pct' => $total > 0 ? self::jsRound($count / $total * 100) : 0,
            ];
        }

        return $rows;
    }

    /**
     * One row per category, counted within a single ward.
     *
     * @return list<array{slug: string, label: string, count: int, pct: int}>
     */
    public static function categoryDensity(array $listings, string $wardCode): array
    {
        $inWard = array_values(array_filter($listings, fn ($listing) => $listing->ward === $wardCode));
        $total = count($inWard);

        return array_map(function (array $category) use ($inWard, $total) {
            $count = count(array_filter($inWard, fn ($listing) => $listing->category === $category['slug']));

            return [
                'slug' => $category['slug'],
                'label' => $category['label'],
                'count' => $count,
                'pct' => $total > 0 ? self::jsRound($count / $total * 100) : 0,
            ];
        }, Locations::CATEGORIES);
    }

    /**
     * Counts per calendar day over the trailing `days` days, oldest first.
     *
     * @return list<int>
     */
    public static function dailyCounts(iterable $items, callable $dateOf, int $days, ?CarbonImmutable $now = null): array
    {
        $today = ($now ?? ViDate::now())->setTimezone(ViDate::ZONE)->startOfDay();
        $index = [];
        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $index[$today->subDays($offset)->format('Y-m-d')] = 0;
        }
        foreach ($items as $item) {
            $date = $dateOf($item);
            if ($date instanceof DateTimeInterface) {
                $key = ViDate::local($date)->format('Y-m-d');
                if (array_key_exists($key, $index)) {
                    $index[$key]++;
                }
            }
        }

        return array_values($index);
    }

    /**
     * Twelve month buckets ending with the current month, labelled "T1".."T12".
     *
     * @return list<array{month: string, label: string, current: int, previous: int}>
     */
    public static function rollingMonths(?CarbonImmutable $now = null, int $length = 12): array
    {
        $now = ($now ?? ViDate::now())->setTimezone(ViDate::ZONE);
        $buckets = [];
        for ($index = 0; $index < $length; $index++) {
            $date = $now->startOfMonth()->subMonthsNoOverflow($length - 1 - $index);
            $buckets[] = ['month' => $date->format('Y-m'), 'label' => 'T'.$date->month, 'current' => 0, 'previous' => 0];
        }

        return $buckets;
    }

    /** Adds one to the bucket of the date's month (a missing date counts in the current month, like dateOrFallback). */
    public static function addToMonth(array &$buckets, ?DateTimeInterface $date, string $series, ?CarbonImmutable $now = null): void
    {
        $month = $date === null
            ? ($now ?? ViDate::now())->setTimezone(ViDate::ZONE)->format('Y-m')
            : ViDate::local($date)->format('Y-m');
        foreach ($buckets as &$bucket) {
            if ($bucket['month'] === $month) {
                $bucket[$series]++;
                break;
            }
        }
    }

    /**
     * Drops leading buckets where every series is 0, always keeping the last one.
     *
     * @return list<array{label: string, current: int, previous: int}>
     */
    public static function trimLeadingEmpty(array $buckets): array
    {
        $buckets = array_values(array_map(
            fn ($bucket) => ['label' => $bucket['label'], 'current' => $bucket['current'], 'previous' => $bucket['previous']],
            $buckets,
        ));
        foreach ($buckets as $index => $bucket) {
            if ($bucket['current'] > 0 || $bucket['previous'] > 0) {
                return array_slice($buckets, $index);
            }
        }

        return array_slice($buckets, -1);
    }

    /** JavaScript Math.round: halves go towards +infinity. */
    public static function jsRound(float $value): int
    {
        return (int) floor($value + 0.5);
    }
}
