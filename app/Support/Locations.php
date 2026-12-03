<?php

namespace App\Support;

/** Port of frontend-react/src/data/locations.js. */
class Locations
{
    public const ALL = 'all';

    /** @var list<array{code: string, label: string}> */
    public const WARDS = [
        ['code' => 'all', 'label' => 'Tất cả Trà Vinh'],
        ['code' => 'phuong-tra-vinh', 'label' => 'Phường Trà Vinh'],
        ['code' => 'phuong-long-duc', 'label' => 'Phường Long Đức'],
        ['code' => 'phuong-nguyet-hoa', 'label' => 'Phường Nguyệt Hóa'],
        ['code' => 'phuong-hoa-thuan', 'label' => 'Phường Hòa Thuận'],
    ];

    /** @var list<array{slug: string, label: string}> */
    public const CATEGORIES = [
        ['slug' => 'tro', 'label' => 'Trọ'],
        ['slug' => 'nha', 'label' => 'Nhà'],
        ['slug' => 'dat', 'label' => 'Đất'],
    ];

    public static function wardLabel(?string $code): string
    {
        if ($code === null || $code === '' || $code === self::ALL) {
            return 'Tất cả Trà Vinh';
        }
        foreach (self::WARDS as $ward) {
            if ($ward['code'] === $code) {
                return $ward['label'];
            }
        }

        return 'Tất cả Trà Vinh';
    }
}
