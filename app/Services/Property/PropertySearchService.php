<?php

namespace App\Services\Property;

use App\Enums\PropertyStatus;
use App\Exceptions\BusinessException;
use App\Models\Property;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Port of PropertyService.search/adminList (criteriaFrom) and PropertySearchRepositoryImpl (buildWhere).
 * Postgres-only operators are rewritten for MySQL:
 * - `attributes @> {"k": v}` → JSON_CONTAINS on the key's path, restricted to scalar values;
 * - `attributes ->> k ~ numeric` → JSON_UNQUOTE(JSON_EXTRACT(...)) REGEXP;
 * - binary collation on slug and LIKE so matching stays case- and accent-sensitive like Postgres.
 * The `sort` parameter is accepted but ignored: results are always newest first, as in Java.
 */
class PropertySearchService
{
    public const DEFAULT_PAGE_SIZE = 20;

    private const RESERVED_SEARCH_PARAMS = ['page', 'size', 'sort', 'q', 'categorySlug', 'status', 'minPrice', 'maxPrice', 'brokerEmail'];

    private const ATTRIBUTE_PREFIX = 'attr.';

    private const ATTRIBUTE_MIN_SUFFIX = '.min';

    private const ATTRIBUTE_MAX_SUFFIX = '.max';

    private const ATTRIBUTE_KEY_PATTERN = '/^[A-Za-z0-9_.-]+$/D';

    private const NUMERIC_JSON_VALUE = '^-?[0-9]+(\\.[0-9]+)?$';

    /** java.math.BigDecimal(String) grammar. */
    private const BIG_DECIMAL_PATTERN = '/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?$/';

    /** Far past DECIMAL(65,30), so no real filter value is refused. */
    private const MAX_DECIMAL_EXPONENT = 100;

    /**
     * Public search: HIDDEN listings never appear; without a status filter only AVAILABLE ones do.
     *
     * @param  array<string, list<string>>  $params  query parameters, one list of values per name
     */
    public function search(array $params): LengthAwarePaginator
    {
        return $this->run($this->criteriaFrom($params), PageRequest::from($params, self::DEFAULT_PAGE_SIZE), false);
    }

    /** @param array<string, list<string>> $params */
    public function adminList(array $params, int $defaultSize = self::DEFAULT_PAGE_SIZE): LengthAwarePaginator
    {
        return $this->run($this->criteriaFrom($params), PageRequest::from($params, $defaultSize), true);
    }

    /** @param array<string, list<string>> $params */
    public function criteriaFrom(array $params): PropertySearchCriteria
    {
        $equals = [];
        $minimums = [];
        $maximums = [];

        foreach ($params as $key => $values) {
            $key = (string) $key;
            if (! str_starts_with($key, self::ATTRIBUTE_PREFIX)) {
                if (! in_array($key, self::RESERVED_SEARCH_PARAMS, true)) {
                    throw BusinessException::badRequest('Tham số tìm kiếm không được hỗ trợ: '.$key);
                }
                continue;
            }
            $expression = substr($key, strlen(self::ATTRIBUTE_PREFIX));
            $rawValue = $this->firstValue($values);
            if (str_ends_with($expression, self::ATTRIBUTE_MIN_SUFFIX)) {
                $minimums[$this->validAttributeKey(substr($expression, 0, -strlen(self::ATTRIBUTE_MIN_SUFFIX)))]
                    = $this->parseDecimal($key, $rawValue);
            } elseif (str_ends_with($expression, self::ATTRIBUTE_MAX_SUFFIX)) {
                $maximums[$this->validAttributeKey(substr($expression, 0, -strlen(self::ATTRIBUTE_MAX_SUFFIX)))]
                    = $this->parseDecimal($key, $rawValue);
            } else {
                $equals[$this->validAttributeKey($expression)] = $this->parseAttributeValue($rawValue);
            }
        }

        return new PropertySearchCriteria(
            $this->blankToNull($params['q'][0] ?? null),
            $this->blankToNull($params['categorySlug'][0] ?? null),
            $this->parseStatus($params['status'][0] ?? null),
            $this->parseOptionalDecimal('minPrice', $params['minPrice'][0] ?? null),
            $this->parseOptionalDecimal('maxPrice', $params['maxPrice'][0] ?? null),
            $equals,
            $minimums,
            $maximums,
            $this->blankToNull($params['brokerEmail'][0] ?? null),
        );
    }

    private function run(PropertySearchCriteria $criteria, PageRequest $page, bool $includeHidden): LengthAwarePaginator
    {
        $query = Property::query()
            ->select('properties.*')
            ->join('categories as c', 'c.id', '=', 'properties.category_id');
        $this->applyWhere($query, $criteria, $includeHidden);

        return $query
            ->with(['category', 'broker'])
            ->orderByDesc('properties.created_at')
            ->orderByDesc('properties.id')
            ->paginate($page->size, ['properties.*'], 'page', $page->page + 1);
    }

    private function applyWhere(Builder $query, PropertySearchCriteria $criteria, bool $includeHidden): void
    {
        if ($criteria->status !== null) {
            $query->where('properties.status', $criteria->status->value);
        } elseif (! $includeHidden) {
            $query->where('properties.status', PropertyStatus::AVAILABLE->value);
        }
        // Public search hides HIDDEN listings unconditionally; admin (includeHidden) must see them.
        if (! $includeHidden) {
            $query->where('properties.status', '<>', PropertyStatus::HIDDEN->value);
        }
        if ($criteria->brokerEmail !== null) {
            // The "Xem tất cả" link of a broker card on /brokers (React sent it too, but Java refused it).
            $query->whereIn('properties.broker_id', User::query()
                ->select('id')
                ->where('email', mb_strtolower($criteria->brokerEmail)));
        }
        if ($criteria->categorySlug !== null) {
            $query->whereRaw('c.slug COLLATE utf8mb4_bin = ?', [$criteria->categorySlug]);
        }
        if ($criteria->query !== null) {
            $like = '%'.mb_strtolower(trim($criteria->query)).'%';
            $query->whereRaw(
                '(LOWER(properties.title) COLLATE utf8mb4_bin LIKE ? OR LOWER(properties.address) COLLATE utf8mb4_bin LIKE ?)',
                [$like, $like],
            );
        }
        if ($criteria->minPrice !== null) {
            $query->whereRaw('properties.price >= CAST(? AS DECIMAL(65,10))', [$criteria->minPrice]);
        }
        if ($criteria->maxPrice !== null) {
            $query->whereRaw('properties.price <= CAST(? AS DECIMAL(65,10))', [$criteria->maxPrice]);
        }
        foreach ($criteria->attributeEquals as $key => $value) {
            $path = $this->jsonPath($key);
            $query->whereRaw(
                "(JSON_CONTAINS(properties.attributes, ?, ?) AND JSON_TYPE(JSON_EXTRACT(properties.attributes, ?)) NOT IN ('ARRAY', 'OBJECT'))",
                [json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), $path, $path],
            );
        }
        foreach ($criteria->attributeMinimums as $key => $value) {
            $this->whereNumericAttribute($query, $key, '>=', $value);
        }
        foreach ($criteria->attributeMaximums as $key => $value) {
            $this->whereNumericAttribute($query, $key, '<=', $value);
        }
    }

    private function whereNumericAttribute(Builder $query, string $key, string $operator, string $value): void
    {
        $path = $this->jsonPath($key);
        $query->whereRaw(
            '(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(properties.attributes, ?)) REGEXP ?'
            .' THEN CAST(JSON_UNQUOTE(JSON_EXTRACT(properties.attributes, ?)) AS DECIMAL(65,10)) '.$operator
            .' CAST(? AS DECIMAL(65,10)) ELSE FALSE END)',
            [$path, self::NUMERIC_JSON_VALUE, $path, $value],
        );
    }

    /** Keys are top-level and may contain dots, so the path member is quoted (`$."a.b"`). */
    private function jsonPath(string $key): string
    {
        return '$."'.$key.'"';
    }

    private function validAttributeKey(string $key): string
    {
        if (trim($key) === '' || preg_match(self::ATTRIBUTE_KEY_PATTERN, $key) !== 1) {
            throw BusinessException::badRequest('Khoá lọc thuộc tính không hợp lệ');
        }

        return $key;
    }

    private function parseStatus(?string $value): ?PropertyStatus
    {
        $normalized = $this->blankToNull($value);
        if ($normalized === null) {
            return null;
        }

        return PropertyStatus::tryFrom(strtoupper($normalized))
            ?? throw BusinessException::badRequest('Trạng thái bất động sản không hợp lệ');
    }

    private function parseOptionalDecimal(string $name, ?string $value): ?string
    {
        $normalized = $this->blankToNull($value);

        return $normalized === null ? null : $this->parseDecimal($name, $normalized);
    }

    private function parseDecimal(string $name, string $value): string
    {
        $trimmed = trim($value);
        $plain = preg_match(self::BIG_DECIMAL_PATTERN, $trimmed) === 1 ? $this->plainDecimal($trimmed) : null;

        return $plain ?? throw BusinessException::badRequest('Giá trị số không hợp lệ cho '.$name);
    }

    private function parseAttributeValue(string $value): bool|int|float|string
    {
        $normalized = $this->blankToNull($value);
        if ($normalized === null) {
            throw BusinessException::badRequest('Giá trị lọc thuộc tính là bắt buộc');
        }
        if (strcasecmp($normalized, 'true') === 0 || strcasecmp($normalized, 'false') === 0) {
            return strcasecmp($normalized, 'true') === 0;
        }
        // A value whose exponent is out of range is compared as text.
        $number = preg_match(self::BIG_DECIMAL_PATTERN, $normalized) === 1 ? $this->plainDecimal($normalized) : null;
        if ($number !== null) {
            return str_contains($number, '.') ? (float) $number : (int) $number;
        }

        return $normalized;
    }

    private function firstValue(mixed $values): string
    {
        if (! is_array($values) || $values === [] || ! is_string($values[0] ?? null)) {
            throw BusinessException::badRequest('Giá trị tham số tìm kiếm là bắt buộc');
        }

        return $values[0];
    }

    private function blankToNull(mixed $value): ?string
    {
        return ! is_string($value) || trim($value) === '' ? null : trim($value);
    }

    /**
     * Expands exponent notation so MySQL CAST(... AS DECIMAL) reads the value BigDecimal did. Null when the
     * exponent is beyond MAX_DECIMAL_EXPONENT: expanding 1e999999999 would need a 1 GB string.
     */
    private function plainDecimal(string $value): ?string
    {
        if (stripos($value, 'e') === false) {
            $sign = str_starts_with($value, '-') ? '-' : '';
            $unsigned = ltrim($value, '+-');
            $unsigned = str_starts_with($unsigned, '.') ? '0'.$unsigned : $unsigned;

            return $sign.rtrim($unsigned, '.');
        }
        [$mantissa, $exponent] = preg_split('/[eE]/', $value);
        $exponentDigits = ltrim($exponent, '+-0');
        if (strlen($exponentDigits) > 3 || (int) $exponentDigits > self::MAX_DECIMAL_EXPONENT) {
            return null;
        }
        $plain = $this->plainDecimal($mantissa);
        $sign = str_starts_with($plain, '-') ? '-' : '';
        [$int, $fraction] = array_pad(explode('.', ltrim($plain, '-')), 2, '');
        $digits = $int.$fraction;
        $point = strlen($int) + (int) $exponent;
        if ($point <= 0) {
            $result = '0.'.str_repeat('0', -$point).$digits;
        } elseif ($point >= strlen($digits)) {
            $result = $digits.str_repeat('0', $point - strlen($digits));
        } else {
            $result = substr($digits, 0, $point).'.'.substr($digits, $point);
        }

        return $sign.$result;
    }
}
