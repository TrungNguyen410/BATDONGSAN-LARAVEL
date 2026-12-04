<?php

namespace App\Services\Property;

use App\Enums\PropertyStatus;

/** Port of PropertySearchCriteria (record). Decimal values are kept as plain decimal strings. */
class PropertySearchCriteria
{
    /**
     * @param  array<string, bool|int|float|string>  $attributeEquals
     * @param  array<string, string>  $attributeMinimums
     * @param  array<string, string>  $attributeMaximums
     */
    public function __construct(
        public readonly ?string $query,
        public readonly ?string $categorySlug,
        public readonly ?PropertyStatus $status,
        public readonly ?string $minPrice,
        public readonly ?string $maxPrice,
        public readonly array $attributeEquals,
        public readonly array $attributeMinimums,
        public readonly array $attributeMaximums,
        public readonly ?string $brokerEmail = null,
    ) {
    }
}
