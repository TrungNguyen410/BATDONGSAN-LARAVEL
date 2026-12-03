<?php

namespace App\Support\Dashboard;

use App\Support\Http\Input;
use Collator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * components/dashboard/DataTable.jsx on the server: search, sort, 10 rows a page and CSV export of the
 * filtered rows. The browser state becomes query parameters: `q`, `sort`, `dir` and `page` (1-based).
 *
 * Rows are plain arrays. Like React, search and sort read the raw row value under the column key
 * (so "Giá" sorts the price label as text and "Phường" sorts by ward code), comparing numbers as numbers
 * and everything else with the Vietnamese collation of localeCompare(..., 'vi').
 */
class DataTable
{
    public const PAGE_SIZE = 10;

    /** @var list<array<string, mixed>> */
    public readonly array $filtered;

    /** @var list<array<string, mixed>> */
    public readonly array $visible;

    public readonly int $pageCount;

    public readonly int $currentPage;

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array{key: string, label: string, sortable?: bool}>  $columns
     * @param  list<string>  $searchKeys
     */
    public function __construct(
        array $rows,
        public readonly array $columns,
        array $searchKeys,
        public readonly string $query = '',
        public readonly ?string $sortKey = null,
        public readonly string $sortDir = 'asc',
        int $page = 1,
    ) {
        $needle = mb_strtolower(trim($query));
        $result = $needle === '' ? $rows : array_values(array_filter($rows, function (array $row) use ($searchKeys, $needle) {
            foreach ($searchKeys as $key) {
                if (str_contains(mb_strtolower(self::text($row[$key] ?? null)), $needle)) {
                    return true;
                }
            }

            return false;
        }));

        if ($sortKey !== null) {
            $collator = class_exists(Collator::class) ? new Collator('vi') : null;
            // usort is stable since PHP 8, like Array.prototype.sort.
            usort($result, function (array $a, array $b) use ($sortKey, $collator) {
                $left = $a[$sortKey] ?? null;
                $right = $b[$sortKey] ?? null;
                $compared = (is_int($left) || is_float($left)) && (is_int($right) || is_float($right))
                    ? $left <=> $right
                    : self::compareText(self::text($left), self::text($right), $collator);

                return $this->sortDir === 'asc' ? $compared : -$compared;
            });
        }

        $this->filtered = $result;
        $this->pageCount = max(1, (int) ceil(count($result) / self::PAGE_SIZE));
        $this->currentPage = min(max(0, $page - 1), $this->pageCount - 1);
        $this->visible = array_slice($result, $this->currentPage * self::PAGE_SIZE, self::PAGE_SIZE);
    }

    /**
     * Vietnamese collation when ext-intl is loaded (it is not in every PHP build, such as XAMPP's
     * default); otherwise a case- and accent-insensitive comparison, so sorting still works.
     */
    public static function compareText(string $left, string $right, ?Collator $collator): int
    {
        if ($collator !== null) {
            return (int) $collator->compare($left, $right);
        }

        return strcmp(Str::lower(Str::ascii($left, 'vi')), Str::lower(Str::ascii($right, 'vi')));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array{key: string, label: string, sortable?: bool}>  $columns
     * @param  list<string>  $searchKeys
     */
    public static function fromRequest(Request $request, array $rows, array $columns, array $searchKeys, string $initialQuery = ''): self
    {
        $sortable = array_column(array_filter($columns, fn ($c) => ($c['sortable'] ?? true) !== false), 'key');
        $sort = Input::text($request->query('sort'));
        $page = Input::text($request->query('page'), '1');

        return new self(
            $rows,
            $columns,
            $searchKeys,
            Input::text($request->query('q'), $initialQuery),
            in_array($sort, $sortable, true) ? $sort : null,
            $request->query('dir') === 'desc' ? 'desc' : 'asc',
            ctype_digit($page) ? (int) $page : 1,
        );
    }

    /** Query string for a column header: the first click sorts ascending, the next one flips. */
    public function sortQuery(string $key, array $keep): array
    {
        $dir = $this->sortKey === $key && $this->sortDir === 'asc' ? 'desc' : 'asc';

        return array_filter(array_merge($keep, ['q' => $this->query, 'sort' => $key, 'dir' => $dir]), fn ($v) => $v !== null && $v !== '');
    }

    /** Query string for a pager button (search and sort kept; a new search goes back to page 1). */
    public function pageQuery(int $page, array $keep): array
    {
        return array_filter(array_merge($keep, [
            'q' => $this->query,
            'sort' => $this->sortKey,
            'dir' => $this->sortKey ? $this->sortDir : null,
            'page' => $page > 1 ? $page : null,
        ]), fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Cells for the CSV of the filtered rows: a column's csv formatter, or the raw value.
     *
     * @param  array<string, callable(array): mixed>  $csv
     * @return list<list<mixed>>
     */
    public function csvRows(array $csv = []): array
    {
        return array_map(fn (array $row) => array_map(
            fn (array $column) => isset($csv[$column['key']]) ? $csv[$column['key']]($row) : ($row[$column['key']] ?? null),
            $this->columns,
        ), $this->filtered);
    }

    /** @return list<string> */
    public function csvLabels(): array
    {
        return array_column($this->columns, 'label');
    }

    /** String(value ?? ''), as the browser turned a cell into text. */
    private static function text(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => '[object Object]',
            default => (string) $value,
        };
    }
}
