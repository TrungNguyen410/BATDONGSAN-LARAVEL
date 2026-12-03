<?php

namespace Tests\Feature\Public;

use App\Enums\PropertyStatus;
use App\Models\Category;
use App\Models\Property;
use App\Models\User;
use App\Support\Notification\SmsSender;
use Database\Seeders\AccountSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\RecordingSmsSender;
use Tests\TestCase;

/** Categories and the demo accounts only; every test creates the listings it talks about. */
abstract class PublicTestCase extends TestCase
{
    use RefreshDatabase;

    protected RecordingSmsSender $sms;

    private int $minutesAgo = 10_000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, AccountSeeder::class]);
        $this->sms = new RecordingSmsSender();
        $this->app->instance(SmsSender::class, $this->sms);
    }

    /**
     * Creates a listing. Each call is one minute newer than the previous one, so creation order is
     * the expected "newest first" order reversed.
     *
     * @param  array<string, mixed>  $attributes  JSON attributes
     */
    protected function listing(
        string $title,
        string $category = 'nha',
        int|string $price = 1_500_000_000,
        PropertyStatus $status = PropertyStatus::AVAILABLE,
        array $attributes = [],
        ?User $broker = null,
    ): Property {
        $property = Property::create([
            'broker_id' => ($broker ?? $this->broker())->id,
            'category_id' => Category::where('slug', $category)->value('id'),
            'title' => $title,
            'address' => 'Địa chỉ của '.$title,
            'price' => $price,
            'status' => $status,
            'attributes' => $attributes,
        ]);
        $createdAt = now()->subMinutes($this->minutesAgo--);
        $property->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        return $property->fresh();
    }

    protected function broker(): User
    {
        return User::findOrFail(AccountSeeder::BROKER_ID);
    }

    protected function makeBroker(string $name, string $email, string $phone, string $status = 'ACTIVE'): User
    {
        return User::create([
            'username' => explode('@', $email)[0],
            'email' => $email,
            'password_hash' => Hash::make('password'),
            'full_name' => $name,
            'phone' => $phone,
            'role' => 'BROKER',
            'status' => $status,
        ]);
    }

    /** @return list<string> titles of a JSON search page */
    protected function apiTitles(string $query = ''): array
    {
        return array_column($this->getJson('/api/v1/properties'.($query !== '' ? '?'.$query : ''))
            ->assertOk()
            ->json('content'), 'title');
    }
}
