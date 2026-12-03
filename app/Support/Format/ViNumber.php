<?php

namespace App\Support\Format;

/** Number formatting equal to JavaScript's toLocaleString('vi-VN', { maximumFractionDigits }). */
class ViNumber
{
    public static function format(float $value, int $maximumFractionDigits = 3): string
    {
        $rounded = round($value, $maximumFractionDigits);
        $text = number_format($rounded, $maximumFractionDigits, ',', '.');
        if ($maximumFractionDigits > 0) {
            $text = rtrim(rtrim($text, '0'), ',');
        }

        return $text === '-0' ? '0' : $text;
    }

    /** JavaScript's String(number): 45 → "45", 45.5 → "45.5". */
    public static function plain(float $value): string
    {
        return (string) (floor($value) === $value ? (int) $value : $value);
    }
}
