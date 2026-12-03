<?php

namespace App\ViewModels;

use Illuminate\Http\Request;

/**
 * Port of SearchPage.jsx (filtersFromQuery, priceOptionsFor, subtitleFor) and buildPropertyQuery() in
 * services/propertyFilters.js. The search page reads these UI parameters from its own URL and turns
 * them into the Java search parameters (categorySlug, attr.*, ...).
 */
class SearchFilters
{
    public const PAGE_SIZE = 9;

    public const SORT_OPTIONS = [
        'newest' => 'Mới nhất',
        'price-asc' => 'Giá thấp đến cao',
        'price-desc' => 'Giá cao đến thấp',
    ];

    /** Sent to the backend, which ignores it (Java always orders newest first). */
    private const SORT_PARAM = [
        'newest' => 'createdAt,desc',
        'price-asc' => 'price,asc',
        'price-desc' => 'price,desc',
    ];

    /** @var array<string, list<array{0: string, 1: string, 2: string}>> label, minPrice, maxPrice */
    public const PRICE_GROUPS = [
        'tro' => [
            ['Mọi mức giá', '', ''],
            ['Dưới 1,5 triệu/tháng', '0', '1500000'],
            ['1,5 - 3 triệu/tháng', '1500000', '3000000'],
            ['Trên 3 triệu/tháng', '3000000', ''],
        ],
        'rent' => [
            ['Mọi mức giá', '', ''],
            ['Dưới 5 triệu/tháng', '0', '5000000'],
            ['5 - 10 triệu/tháng', '5000000', '10000000'],
            ['Trên 10 triệu/tháng', '10000000', ''],
        ],
        'sale' => [
            ['Mọi mức giá', '', ''],
            ['Dưới 1 tỷ', '0', '1000000000'],
            ['1 - 3 tỷ', '1000000000', '3000000000'],
            ['3 - 5 tỷ', '3000000000', '5000000000'],
            ['Trên 5 tỷ', '5000000000', ''],
        ],
    ];

    public function __construct(
        public readonly string $query,
        public readonly string $category,
        public readonly string $transaction,
        public readonly string $ward,
        public readonly string $houseType,
        public readonly string $minPrice,
        public readonly string $maxPrice,
        public readonly string $minArea,
        public readonly string $maxArea,
        public readonly string $broker,
        public readonly string $brokerName,
        public readonly string $sort,
        public readonly int $page,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $value = fn (string $name): string => is_string($request->query($name)) ? $request->query($name) : '';

        $category = in_array($value('category'), ['tro', 'nha', 'dat'], true) ? $value('category') : 'all';
        $transaction = $category === 'tro'
            ? 'rent'
            : (in_array($value('transaction'), ['rent', 'sale'], true) ? $value('transaction') : 'all');
        $sort = array_key_exists($value('sort'), self::SORT_OPTIONS) ? $value('sort') : 'newest';
        // The URL page is 1-based; the backend page is 0-based like Spring.
        $page = ctype_digit($value('page')) && (int) $value('page') > 0 ? (int) $value('page') - 1 : 0;

        return new self(
            query: $value('query') !== '' ? $value('query') : $value('q'),
            category: $category,
            transaction: $transaction,
            ward: $value('ward') !== '' ? $value('ward') : 'all',
            houseType: $value('houseType') !== '' ? $value('houseType') : 'all',
            minPrice: $value('minPrice'),
            maxPrice: $value('maxPrice'),
            minArea: $value('minArea'),
            maxArea: $value('maxArea'),
            broker: $value('broker'),
            brokerName: $value('brokerName'),
            sort: $sort,
            page: $page,
        );
    }

    /**
     * buildPropertyQuery({...filters, page, size, sort}).
     *
     * @return array<string, list<string>>
     */
    public function toSearchParams(): array
    {
        $params = [];
        if ($this->query !== '') {
            $params['q'] = [trim($this->query)];
        }
        if ($this->category !== 'all') {
            $params['categorySlug'] = [$this->category];
        }
        if ($this->transaction !== 'all') {
            $params['attr.transaction'] = [$this->transaction];
        }
        if ($this->ward !== 'all') {
            $params['attr.ward'] = [$this->ward];
        }
        if ($this->houseType !== 'all') {
            $params['attr.houseType'] = [$this->houseType];
        }
        if ($this->minPrice !== '') {
            $params['minPrice'] = [$this->minPrice];
        }
        if ($this->maxPrice !== '') {
            $params['maxPrice'] = [$this->maxPrice];
        }
        if ($this->minArea !== '') {
            $params['attr.area.min'] = [$this->minArea];
        }
        if ($this->maxArea !== '') {
            $params['attr.area.max'] = [$this->maxArea];
        }
        if ($this->broker !== '') {
            // The backend has no such parameter and answers 400; kept as in React + Java.
            $params['brokerEmail'] = [trim($this->broker)];
        }
        $params['size'] = [(string) self::PAGE_SIZE];
        $params['page'] = [(string) $this->page];
        $params['sort'] = [self::SORT_PARAM[$this->sort]];

        return $params;
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    public function priceOptions(): array
    {
        return self::priceOptionsFor($this->category, $this->transaction);
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    public static function priceOptionsFor(string $category, string $transaction): array
    {
        if ($category === 'tro') {
            return self::PRICE_GROUPS['tro'];
        }

        return $transaction === 'rent' ? self::PRICE_GROUPS['rent'] : self::PRICE_GROUPS['sale'];
    }

    public function priceLabel(): string
    {
        if ($this->category === 'tro') {
            return 'Giá trọ';
        }

        return $this->transaction === 'rent' ? 'Giá thuê' : 'Giá bán';
    }

    public function priceValue(): string
    {
        return $this->minPrice.'-'.$this->maxPrice;
    }

    public function showsTransactionTabs(): bool
    {
        return in_array($this->category, ['nha', 'dat'], true);
    }

    public function showsHouseType(): bool
    {
        return $this->category === 'nha' && $this->transaction === 'rent';
    }

    public function showsArea(): bool
    {
        return $this->category !== 'tro';
    }

    public function subtitle(): string
    {
        if ($this->broker !== '') {
            return 'Tin đăng của '.($this->brokerName !== '' ? $this->brokerName : 'môi giới');
        }
        if (trim($this->query) !== '') {
            return 'Kết quả cho "'.trim($this->query).'"';
        }

        return match (true) {
            $this->category === 'tro' => 'Phòng trọ tại Trà Vinh',
            $this->category === 'nha' && $this->transaction === 'rent' => 'Nhà cho thuê tại Trà Vinh',
            $this->category === 'nha' => 'Nhà đất bán tại Trà Vinh',
            $this->category === 'dat' && $this->transaction === 'rent' => 'Đất cho thuê tại Trà Vinh',
            $this->category === 'dat' => 'Đất bán tại Trà Vinh',
            default => '',
        };
    }

    /** @return array<string, string> the applied filters as URL parameters (empty and "all" values dropped) */
    public function urlParams(): array
    {
        return array_filter([
            'query' => $this->query,
            'category' => $this->category === 'all' ? '' : $this->category,
            'transaction' => $this->transaction === 'all' ? '' : $this->transaction,
            'ward' => $this->ward === 'all' ? '' : $this->ward,
            'houseType' => $this->houseType === 'all' ? '' : $this->houseType,
            'minPrice' => $this->minPrice,
            'maxPrice' => $this->maxPrice,
            'minArea' => $this->minArea,
            'maxArea' => $this->maxArea,
            'broker' => $this->broker,
            'brokerName' => $this->brokerName,
            'sort' => $this->sort === 'newest' ? '' : $this->sort,
        ], fn (string $value) => $value !== '');
    }

    /**
     * Pagination.jsx buildPageList(): first, last, current and its neighbours; gaps become "...".
     *
     * @return list<int|string>
     */
    public static function pageList(int $current, int $total): array
    {
        if ($total <= 5) {
            return range(1, max($total, 1));
        }
        $keep = array_unique([1, $total, $current - 1, $current, $current + 1]);
        $sorted = array_values(array_filter($keep, fn (int $page) => $page >= 1 && $page <= $total));
        sort($sorted);
        $result = [];
        foreach ($sorted as $index => $page) {
            if ($index > 0 && $page - $sorted[$index - 1] > 1) {
                $result[] = '...';
            }
            $result[] = $page;
        }

        return $result;
    }
}
