<?php

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;
use App\Models\Property;
use App\Models\User;
use App\Models\ViewingAppointment;
use Database\Seeders\FlywayPropertySeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class AuthorizationTest extends AuthTestCase
{
    public function test_guests_are_sent_to_login_for_both_workspaces(): void
    {
        $this->get(route('broker.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.overview'))->assertRedirect(route('login'));
    }

    public function test_broker_cannot_open_the_admin_workspace(): void
    {
        $this->loginAsBroker();

        $this->get(route('broker.dashboard'))->assertOk();
        $this->get(route('admin.overview'))->assertForbidden()->assertSee('Truy cập bị từ chối');
    }

    public function test_admin_cannot_open_the_broker_workspace(): void
    {
        $this->loginAsAdmin();

        $this->get(route('admin.overview'))->assertOk();
        $this->get(route('broker.dashboard'))->assertForbidden();
    }

    public function test_locking_an_account_ends_its_open_session(): void
    {
        $this->loginAsBroker();
        $this->broker()->forceFill(['status' => UserStatus::LOCKED])->save();

        $this->get(route('broker.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_password_change_elsewhere_ends_older_sessions(): void
    {
        $this->loginAsBroker();
        $this->travel(2)->seconds();
        $this->broker()->forceFill(['password_changed_at' => now()])->save();

        $this->get(route('broker.dashboard'))->assertRedirect(route('login'));
    }

    public function test_sessions_expire_after_24_hours_like_the_jwt(): void
    {
        $this->loginAsBroker();

        $this->travel(23)->hours();
        $this->get(route('broker.dashboard'))->assertOk();

        $this->travel(1)->hours();
        $this->get(route('broker.dashboard'))->assertRedirect(route('login'));
    }

    public function test_an_ended_session_is_sent_to_login_on_the_account_pages(): void
    {
        $this->loginAsBroker();
        $this->broker()->forceFill(['status' => UserStatus::LOCKED])->save();

        $this->get(route('account.password'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->loginAsAdmin();
        $this->travel(25)->hours();
        $this->patch(route('account.password.update'), [
            'current_password' => self::PASSWORD,
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_property_policy_hides_other_brokers_listings_as_not_found(): void
    {
        $this->seed(FlywayPropertySeeder::class);
        $property = Property::firstOrFail();
        $other = $this->otherBroker();

        $this->assertTrue(Gate::forUser($this->broker())->allows('manage', $property));
        $denied = Gate::forUser($other)->inspect('manage', $property);
        $this->assertTrue($denied->denied());
        $this->assertSame(404, $denied->status());
        $this->assertSame('Không tìm thấy bất động sản', $denied->message());
    }

    public function test_viewing_policy_only_lets_the_listing_owner_update(): void
    {
        $this->seed(FlywayPropertySeeder::class);
        $appointment = ViewingAppointment::create([
            'property_id' => Property::firstOrFail()->id,
            'visitor_name' => 'Khách',
            'visitor_phone' => '0912345679',
        ]);

        $this->assertTrue(Gate::forUser($this->broker())->allows('updateAsBroker', $appointment));
        $denied = Gate::forUser($this->otherBroker())->inspect('updateAsBroker', $appointment);
        $this->assertSame(404, $denied->status());
        $this->assertSame('Không tìm thấy lịch hẹn', $denied->message());
    }

    private function otherBroker(): User
    {
        return User::create([
            'username' => 'other-broker',
            'email' => 'other@congtinland.vn',
            'password_hash' => Hash::make(self::PASSWORD),
            'full_name' => 'Môi giới khác',
            'phone' => '0911111111',
            'role' => 'BROKER',
        ]);
    }
}
