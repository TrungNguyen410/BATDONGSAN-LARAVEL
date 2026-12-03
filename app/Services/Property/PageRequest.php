<?php

namespace App\Services\Property;

/**
 * Spring Data's Pageable resolution: 0-based `page`, `size` defaulting per endpoint and capped by
 * spring.data.web.pageable.max-page-size (50). Unparseable or out-of-range values fall back to defaults.
 */
class PageRequest
{
    public const MAX_PAGE_SIZE = 50;

    public function __construct(public readonly int $page, public readonly int $size)
    {
    }

    /** @param array<string, list<string>> $params */
    public static function from(array $params, int $defaultSize): self
    {
        $page = self::parseInt($params['page'][0] ?? null);
        $size = self::parseInt($params['size'][0] ?? null);

        return new self(
            $page === null || $page < 0 ? 0 : $page,
            $size === null || $size < 1 ? $defaultSize : min($size, self::MAX_PAGE_SIZE),
        );
    }

    /** Integer.parseInt: optional sign and digits only, within the 32-bit range. */
    private static function parseInt(mixed $value): ?int
    {
        if (! is_string($value) || preg_match('/^[+-]?\d{1,10}$/', $value) !== 1) {
            return null;
        }
        $number = (int) $value;

        return $number > 2_147_483_647 || $number < -2_147_483_648 ? null : $number;
    }
}
