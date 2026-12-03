<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\PropertyStatus;
use App\Models\Category;
use App\Models\Property;
use App\Models\User;
use App\Models\ViewingAppointment;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Auth\AuthTestCase;

/** The demo admin is logged in through the real flow, including the e-mailed MFA code. */
abstract class AdminTestCase extends AuthTestCase
{
    private int $minutesAgo = 10_000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loginAsAdmin();
    }

    /** @param array<string, mixed> $attributes */
    protected function listing(string $title, string $category = 'nha', PropertyStatus $status = PropertyStatus::AVAILABLE, array $attributes = [], ?User $broker = null): Property
    {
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

    protected function makeBroker(string $name, string $username, string $phone): User
    {
        return User::create([
            'username' => $username,
            'email' => $username.'@congtinland.vn',
            'password_hash' => Hash::make('password'),
            'full_name' => $name,
            'phone' => $phone,
            'role' => 'BROKER',
            'status' => 'ACTIVE',
        ]);
    }
}
