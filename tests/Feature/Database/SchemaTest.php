<?php

namespace Tests\Feature\Database;

use App\Enums\MediaType;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Property;
use App\Models\User;
use App\Models\ViewingAppointment;
use Database\Seeders\AccountSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_seeds_the_three_categories(): void
    {
        $this->assertSame(['dat', 'nha', 'tro'], Category::orderBy('slug')->pluck('slug')->all());
    }

    public function test_demo_accounts_log_in_with_the_flyway_password(): void
    {
        $admin = User::findOrFail(AccountSeeder::ADMIN_ID);
        $broker = User::findOrFail(AccountSeeder::BROKER_ID);

        $this->assertSame(UserRole::ADMIN, $admin->role);
        $this->assertSame(UserRole::BROKER, $broker->role);
        $this->assertTrue(Hash::check('password', $admin->getAuthPassword()));
        $this->assertTrue(Hash::check('password', $broker->getAuthPassword()));
    }

    public function test_flyway_listings_keep_their_json_attributes(): void
    {
        $property = Property::with('broker', 'category')->findOrFail('22222222-2222-2222-2222-222222222223');

        $this->assertSame('tro', $property->category->slug);
        $this->assertSame(AccountSeeder::BROKER_ID, $property->broker->id);
        $this->assertSame(PropertyStatus::AVAILABLE, $property->status);
        $this->assertSame('phuong-nguyet-hoa', $property->attributes['ward']);
        $this->assertCount(2, $property->attributes['rooms']);
    }

    public function test_phone_is_unique_after_removing_whitespace(): void
    {
        $this->expectException(QueryException::class);

        $this->makeBroker('dup-phone', '0901234567');
    }

    public function test_blank_and_missing_phones_never_collide(): void
    {
        $this->makeBroker('no-phone-1', null);
        $this->makeBroker('no-phone-2', null);
        $this->makeBroker('blank-phone-1', '  ');
        $this->makeBroker('blank-phone-2', '');

        $this->assertSame(4, User::where('username', 'like', '%-phone-%')->count());
    }

    public function test_a_property_holds_at_most_one_video(): void
    {
        $property = Property::firstOrFail();
        $this->addMedia($property, MediaType::IMAGE);
        $this->addMedia($property, MediaType::IMAGE);
        $this->addMedia($property, MediaType::VIDEO_LINK);

        $this->expectException(QueryException::class);

        $this->addMedia($property, MediaType::VIDEO_FILE);
    }

    public function test_the_one_video_limit_is_per_property(): void
    {
        [$first, $second] = Property::query()->limit(2)->get()->all();

        $this->addMedia($first, MediaType::VIDEO_LINK);
        $this->addMedia($second, MediaType::VIDEO_FILE);

        $this->assertSame(2, Media::query()->whereIn('property_id', [$first->id, $second->id])->count());
    }

    public function test_price_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);

        Property::firstOrFail()->forceFill(['price' => -1])->save();
    }

    public function test_deleting_a_property_cascades_to_media_and_viewings(): void
    {
        $property = Property::firstOrFail();
        $this->addMedia($property, MediaType::IMAGE);
        ViewingAppointment::create([
            'property_id' => $property->id,
            'visitor_name' => 'Khách',
            'visitor_phone' => '0912345679',
        ]);

        $property->delete();

        $this->assertSame(0, Media::where('property_id', $property->id)->count());
        $this->assertSame(0, ViewingAppointment::where('property_id', $property->id)->count());
    }

    public function test_audit_log_is_append_only(): void
    {
        $log = AuditLog::firstOrFail();

        $this->expectException(LogicException::class);

        $log->update(['detail' => 'sửa']);
    }

    private function makeBroker(string $username, ?string $phone): User
    {
        return User::create([
            'username' => $username,
            'email' => $username.'@example.test',
            'password_hash' => Hash::make('password'),
            'full_name' => $username,
            'phone' => $phone,
            'role' => 'BROKER',
        ]);
    }

    private function addMedia(Property $property, MediaType $type): Media
    {
        return Media::create([
            'property_id' => $property->id,
            'media_type' => $type,
            'url' => 'https://example.test/'.uniqid(),
            'is_thumbnail' => false,
        ]);
    }
}
