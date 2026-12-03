<?php

namespace App\Services\Property;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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

    /**
     * Every row of a paged list, fetched MAX_PAGE_SIZE at a time. The dashboards need all rows:
     * a single page left everything past the first 50 out of the lists, counts and exports.
     *
     * @param  callable(self): LengthAwarePaginator  $fetch
     * @return list<mixed>
     */
    public static function all(callable $fetch): array
    {
        $rows = [];
        $page = 0;
        do {
            $result = $fetch(new self($page, self::MAX_PAGE_SIZE));
            array_push($rows, ...$result->items());
            $page++;
        } while ($page < $result->lastPage());

        return $rows;
    }

    /** Integer.parseInt: optional sign and digits only, within the 32-bit range. */
    private static function parseInt(mixed $value): ?int
    {
        if (! is_string($value) || preg_match('/^[+-]?\d{1,10}$/D', $value) !== 1) {
            return null;
        }
        $number = (int) $value;

        return $number > 2_147_483_647 || $number < -2_147_483_648 ? null : $number;
    }
}
