<?php

namespace App\Support\Format;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * The Intl.DateTimeFormat('vi-VN', ...) outputs the dashboards use, in the browser's time zone
 * (Vietnam). Each method names the React options it reproduces.
 */
class ViDate
{
    public const ZONE = 'Asia/Ho_Chi_Minh';

    public static function local(DateTimeInterface $value): CarbonImmutable
    {
        return CarbonImmutable::instance($value)->setTimezone(self::ZONE);
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONE);
    }

    /** { month: 'numeric', year: 'numeric' } => "12/2026" */
    public static function monthYear(DateTimeInterface $value): string
    {
        return self::local($value)->format('n/Y');
    }

    /** { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' } => "14:30 02-12" */
    public static function timeDayMonth(DateTimeInterface $value): string
    {
        return self::local($value)->format('H:i d-m');
    }

    /** { dateStyle: 'short', timeStyle: 'short' } => "14:30 2/12/26" */
    public static function shortDateTime(DateTimeInterface $value): string
    {
        return self::local($value)->format('H:i j/n/y');
    }

    /** { dateStyle: 'short' } => "2/12/26" */
    public static function shortDate(DateTimeInterface $value): string
    {
        return self::local($value)->format('j/n/y');
    }

    /** { day: '2-digit', month: '2-digit', year: 'numeric' } => "02/12/2026" */
    public static function fullDate(DateTimeInterface $value): string
    {
        return self::local($value)->format('d/m/Y');
    }

    /** Jackson's Instant output, which the React CSV exports wrote as is. */
    public static function isoInstant(?DateTimeInterface $value): string
    {
        if ($value === null) {
            return '';
        }
        $utc = CarbonImmutable::instance($value)->utc();
        $fraction = rtrim($utc->format('u'), '0');

        return $utc->format('Y-m-d\TH:i:s').($fraction === '' ? '' : '.'.str_pad($fraction, $fraction === '' ? 0 : (strlen($fraction) <= 3 ? 3 : 6), '0')).'Z';
    }
}
