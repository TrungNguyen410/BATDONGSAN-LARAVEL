<?php

namespace Tests\Feature\Broker;

use App\Enums\AppointmentStatus;
use App\Enums\PropertyStatus;
use App\Models\Category;
use App\Models\Property;
use App\Models\User;
use App\Models\ViewingAppointment;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Auth\AuthTestCase;

/** The demo broker is logged in through the real flow; uploads go to a fake public disk. */
abstract class BrokerTestCase extends AuthTestCase
{
    private int $minutesAgo = 10_000;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->loginAsBroker();
    }

    /** @param  array<string, mixed>  $attributes */
    protected function listing(
        string $title,
        string $category = 'nha',
        PropertyStatus $status = PropertyStatus::AVAILABLE,
        array $attributes = [],
        ?User $broker = null,
    ): Property {
        $property = Property::create([
            'broker_id' => ($broker ?? $this->broker())->id,
            'category_id' => Category::where('slug', $category)->value('id'),
            'title' => $title,
            'address' => 'Địa chỉ của '.$title,
            'price' => 1_500_000_000,
            'status' => $status,
            'attributes' => $attributes,
        ]);
        $createdAt = now()->subMinutes($this->minutesAgo--);
        $property->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        return $property->fresh();
    }

    protected function viewing(Property $property, string $name, AppointmentStatus $status = AppointmentStatus::PENDING): ViewingAppointment
    {
        return ViewingAppointment::create([
            'property_id' => $property->id,
            'visitor_name' => $name,
            'visitor_phone' => '0912345678',
            'requested_at' => now()->addDays(2),
            'status' => $status,
        ]);
    }

    protected function otherBroker(): User
    {
        return User::create([
            'username' => 'other-broker',
            'email' => 'other@congtinland.vn',
            'password_hash' => Hash::make('password'),
            'full_name' => 'Trần Thị B',
            'phone' => '0987654321',
            'role' => 'BROKER',
            'status' => 'ACTIVE',
        ]);
    }

    /** @return array<string, mixed> a filled-in listing form */
    protected function listingForm(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Nhà phố mới',
            'categorySlug' => 'nha',
            'transaction' => 'sale',
            'ward' => 'phuong-tra-vinh',
            'address' => '12 Nguyễn Đáng',
            'price' => '2500000000',
            'length' => '20',
            'width' => '5',
            'mapEmbedInput' => '',
            'bedrooms' => '3',
            'bathrooms' => '2',
            'houseType' => 'tret',
            'description' => 'Nhà mới xây.',
            'amenities' => ['Wifi'],
            'coverUrl' => '',
        ], $overrides);
    }
}
