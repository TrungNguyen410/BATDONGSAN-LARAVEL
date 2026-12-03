<?php

namespace App\Services\Property;

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Media;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public read side: PropertyService.publicDetail, MediaService.listPublic, CategoryService.all and
 * UserProfileService.brokerContact. RENTED and SOLD listings stay visible; HIDDEN ones are "not found".
 */
class PublicPropertyService
{
    private const PROPERTY_NOT_FOUND = 'Không tìm thấy bất động sản';

    public function detail(string $propertyId): Property
    {
        $property = Property::with(['category', 'broker'])->find($propertyId);
        if ($property === null || $property->status === PropertyStatus::HIDDEN) {
            throw BusinessException::notFound(self::PROPERTY_NOT_FOUND);
        }

        return $property;
    }

    /** @return Collection<int, Media> */
    public function media(string $propertyId): Collection
    {
        $property = Property::find($propertyId);
        if ($property === null || $property->status === PropertyStatus::HIDDEN) {
            throw BusinessException::notFound(self::PROPERTY_NOT_FOUND);
        }

        return Media::where('property_id', $property->id)->orderBy('uploaded_at')->get();
    }

    /** @return Collection<int, Category> */
    public function categories(): Collection
    {
        return Category::orderBy('id')->get();
    }

    public function brokerContact(string $brokerId): User
    {
        $broker = User::find($brokerId);
        if ($broker === null) {
            // findUser() in UserProfileService.
            throw BusinessException::notFound('Không tìm thấy người dùng');
        }
        if ($broker->role !== UserRole::BROKER || $broker->status !== UserStatus::ACTIVE) {
            throw BusinessException::notFound('Không tìm thấy môi giới');
        }

        return $broker;
    }
}
