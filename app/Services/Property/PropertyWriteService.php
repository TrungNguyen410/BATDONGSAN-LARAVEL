<?php

namespace App\Services\Property;

use App\Enums\PropertyStatus;
use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Property;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Port of the broker and admin write side of PropertyService: mine, create, update, updateStatus,
 * adminUpdateStatus, delete, plus normalizeAttributes / findCategory / requireWard.
 */
class PropertyWriteService
{
    private const MAX_ATTRIBUTE_ENTRIES = 20;

    private const MAX_ATTRIBUTE_VALUE_LENGTH = 10_000;

    private const MAX_ATTRIBUTE_LIST_SIZE = 100;

    private const ATTRIBUTE_KEY_PATTERN = '/^[A-Za-z0-9_.-]+$/D';

    private const NOT_FOUND = 'Không tìm thấy bất động sản';

    public function __construct(private readonly BrokerAccess $access)
    {
    }

    /**
     * GET /properties/mine. Java passes the Pageable without a sort, so Postgres returns the rows in
     * storage order; creation order is the closest stable equivalent.
     */
    public function mine(string $brokerId, PageRequest $page): LengthAwarePaginator
    {
        $broker = $this->access->requireActiveBroker($brokerId);
        $query = Property::with(['category', 'broker'])
            ->where('broker_id', $broker->id)
            ->orderBy('created_at')
            ->orderBy('id');
        $total = (clone $query)->count();
        $items = $query->offset($page->page * $page->size)->limit($page->size)->get();

        return new LengthAwarePaginator($items, $total, $page->size, $page->page + 1);
    }

    /** @param array{categoryId?: mixed, categorySlug?: ?string, title: string, address: string, price: mixed, attributes?: ?array} $input */
    public function create(string $brokerId, array $input): Property
    {
        $broker = $this->access->requireActiveBroker($brokerId);
        $category = $this->findCategory($input['categoryId'] ?? null, $input['categorySlug'] ?? null);
        $attributes = $this->normalizeAttributes($input['attributes'] ?? null);
        $this->requireWard($attributes);

        $property = new Property([
            'broker_id' => $broker->id,
            'category_id' => $category->id,
            'title' => trim($input['title']),
            'address' => trim($input['address']),
            'price' => (string) $input['price'],
            'status' => PropertyStatus::AVAILABLE,
            'attributes' => $attributes,
        ]);
        $property->save();

        return $property->load(['category', 'broker']);
    }

    /** Unlike create, Java does not require a ward here. */
    public function update(string $brokerId, string $propertyId, array $input): Property
    {
        $broker = $this->access->requireActiveBroker($brokerId);
        $property = $this->findOwnedProperty($propertyId, $broker);
        $category = $this->findCategory($input['categoryId'] ?? null, $input['categorySlug'] ?? null);
        $property->fill([
            'category_id' => $category->id,
            'title' => trim($input['title']),
            'address' => trim($input['address']),
            'price' => (string) $input['price'],
            'attributes' => $this->normalizeAttributes($input['attributes'] ?? null),
        ])->save();

        return $property->load(['category', 'broker']);
    }

    public function updateStatus(string $brokerId, string $propertyId, PropertyStatus $status): Property
    {
        $broker = $this->access->requireActiveBroker($brokerId);
        $property = $this->findOwnedProperty($propertyId, $broker);
        $property->status = $status;
        $property->save();

        return $property->load(['category', 'broker']);
    }

    public function adminUpdateStatus(string $propertyId, PropertyStatus $status): Property
    {
        $property = $this->findProperty($propertyId);
        $property->status = $status;
        $property->save();

        return $property->load(['category', 'broker']);
    }

    /** Media rows go with the listing (ON DELETE CASCADE); their files stay on disk, as in Java. */
    public function delete(string $brokerId, string $propertyId): void
    {
        $broker = $this->access->requireActiveBroker($brokerId);
        $this->findOwnedProperty($propertyId, $broker)->delete();
    }

    /** @return array<string, mixed> */
    public function normalizeAttributes(?array $attributes): array
    {
        if ($attributes === null) {
            return [];
        }
        if (count($attributes) > self::MAX_ATTRIBUTE_ENTRIES) {
            throw BusinessException::badRequest('Quá nhiều thuộc tính (tối đa '.self::MAX_ATTRIBUTE_ENTRIES.')');
        }
        $normalized = [];
        foreach ($attributes as $key => $value) {
            $key = $this->validAttributeKey((string) $key);
            $this->validateAttributeValue($key, $value, 0);
            if ($key === 'lat' && self::isNumber($value) && ($value < -90 || $value > 90)) {
                throw BusinessException::badRequest('lat phải nằm trong khoảng -90 đến 90');
            }
            if ($key === 'lng' && self::isNumber($value) && ($value < -180 || $value > 180)) {
                throw BusinessException::badRequest('lng phải nằm trong khoảng -180 đến 180');
            }
            $normalized[$key] = $value;
        }

        return $normalized;
    }

    /**
     * Scalars at any depth; a list only at the top level; a map up to one level deep (so
     * costs-style "map of flat objects" passes), anything deeper is rejected.
     */
    private function validateAttributeValue(string $key, mixed $value, int $depth): void
    {
        if ($value === null || self::isNumber($value) || is_bool($value)) {
            return;
        }
        if (is_string($value)) {
            if (mb_strlen($value) > self::MAX_ATTRIBUTE_VALUE_LENGTH) {
                throw BusinessException::badRequest('Giá trị thuộc tính quá dài cho khoá: '.$key);
            }

            return;
        }
        if (is_array($value) && array_is_list($value) && $depth === 0) {
            if (count($value) > self::MAX_ATTRIBUTE_LIST_SIZE) {
                throw BusinessException::badRequest(
                    'Danh sách quá dài cho khoá: '.$key.' (tối đa '.self::MAX_ATTRIBUTE_LIST_SIZE.')'
                );
            }
            foreach ($value as $element) {
                $this->validateAttributeValue($key, $element, $depth + 1);
            }

            return;
        }
        if (is_array($value) && ! array_is_list($value) && $depth <= 1) {
            if (count($value) > self::MAX_ATTRIBUTE_ENTRIES) {
                throw BusinessException::badRequest('Quá nhiều thuộc tính (tối đa '.self::MAX_ATTRIBUTE_ENTRIES.')');
            }
            foreach ($value as $nested) {
                $this->validateAttributeValue($key, $nested, $depth + 1);
            }

            return;
        }

        throw BusinessException::badRequest('Giá trị thuộc tính phải là chuỗi, số hoặc boolean cho khoá: '.$key);
    }

    private function validAttributeKey(string $key): string
    {
        if (trim($key) === '' || preg_match(self::ATTRIBUTE_KEY_PATTERN, $key) !== 1) {
            throw BusinessException::badRequest('Khoá lọc thuộc tính không hợp lệ');
        }

        return $key;
    }

    /** @param array<string, mixed> $attributes */
    private function requireWard(array $attributes): void
    {
        $ward = $attributes['ward'] ?? null;
        if (! is_string($ward) || trim($ward) === '') {
            throw BusinessException::badRequest('Vui lòng chọn phường/xã');
        }
    }

    private function findCategory(mixed $categoryId, ?string $categorySlug): Category
    {
        $slug = $categorySlug === null || trim($categorySlug) === '' ? null : $categorySlug;
        if (($categoryId === null || $categoryId === '') && $slug === null) {
            throw BusinessException::badRequest('Cần cung cấp categoryId hoặc categorySlug');
        }
        $category = $categoryId !== null && $categoryId !== ''
            ? Category::find($categoryId)
            : Category::where('slug', mb_strtolower(trim($slug)))->first();

        return $category ?? throw BusinessException::notFound('Không tìm thấy danh mục');
    }

    private function findOwnedProperty(string $propertyId, User $broker): Property
    {
        $property = $this->findProperty($propertyId);
        if ($property->broker_id !== $broker->id) {
            throw BusinessException::notFound(self::NOT_FOUND);
        }

        return $property;
    }

    private function findProperty(string $propertyId): Property
    {
        return Property::find($propertyId) ?? throw BusinessException::notFound(self::NOT_FOUND);
    }

    private static function isNumber(mixed $value): bool
    {
        return is_int($value) || is_float($value);
    }
}
