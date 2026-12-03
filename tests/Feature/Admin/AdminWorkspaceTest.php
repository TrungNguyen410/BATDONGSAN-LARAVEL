<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\AuditAction;
use App\Enums\PropertyStatus;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\AccountSeeder;

/** #/admin/* sections and the four audited admin actions. */
class AdminWorkspaceTest extends AdminTestCase
{
    public function test_bracketed_parameters_are_ignored_instead_of_failing(): void
    {
        $arrays = ['q' => ['x'], 'status' => ['x'], 'sort' => ['x'], 'page' => ['x'], 'range' => ['x'],
            'from' => ['x'], 'to' => ['x'], 'ward' => ['x'], 'category' => ['x']];
        foreach (['admin.overview', 'admin.brokers', 'admin.properties', 'admin.viewings', 'admin.reports', 'admin.audit'] as $page) {
            $this->get(route($page, $arrays))->assertOk();
        }

        $broker = User::findOrFail(AccountSeeder::BROKER_ID);
        $this->from(route('admin.brokers'))
            ->patch(route('admin.users.status', $broker->id), ['status' => ['LOCKED']])
            ->assertSessionHasErrors(['general' => 'Nội dung yêu cầu không hợp lệ']);
        $this->assertSame(UserStatus::ACTIVE, $broker->fresh()->status);
    }

    public function test_every_broker_listing_and_viewing_is_loaded_even_past_fifty(): void
    {
        for ($i = 1; $i <= 51; $i++) {
            $this->makeBroker('Môi giới '.$i, 'moigioi'.$i, sprintf('09%08d', $i));
        }
        $listing = null;
        for ($i = 1; $i <= 51; $i++) {
            $listing = $this->listing('Tin số '.$i, attributes: ['ward' => 'phuong-tra-vinh']);
            $this->viewing($listing, 'Khách số '.$i);
        }

        $this->get(route('admin.brokers', ['q' => 'moigioi51']))->assertOk()->assertSee('moigioi51@congtinland.vn');
        $workspace = \App\ViewModels\AdminWorkspace::load($this->admin());
        $this->assertCount(53, $workspace->users); // 51 + the seeded admin and broker
        $this->assertCount(52, $workspace->brokers);
        $this->assertCount(51, $workspace->properties);
        $this->assertCount(51, $workspace->viewings);
        $this->assertCount(51, array_unique(array_map(fn ($p) => $p->id, $workspace->properties)));
    }

    public function test_the_create_broker_form_is_labelled_in_vietnamese(): void
    {
        $this->get(route('admin.brokers'))->assertOk()
            ->assertSee('Tên đăng nhập')
            ->assertDontSee('>Username<', false);
    }

    public function test_every_section_renders(): void
    {
        $house = $this->listing('Nhà phố trung tâm', attributes: ['ward' => 'phuong-tra-vinh']);
        $this->viewing($house, 'Lê Văn Khách', AppointmentStatus::CONFIRMED);

        $this->get(route('admin.overview'))->assertOk()
            ->assertSee('Tổng số người dùng')
            ->assertSee('Hoạt động hệ thống theo tháng')
            ->assertSee('Cập nhật tin đăng: Nhà phố trung tâm')
            ->assertSee('Tình trạng hệ thống');
        $this->get(route('admin.brokers'))->assertOk()->assertSee('Cấp tài khoản môi giới')->assertSee('Nguyễn Văn A');
        $this->get(route('admin.properties'))->assertOk()->assertSee('Nhà phố trung tâm')->assertSee('1/1 tin đăng');
        $this->get(route('admin.viewings'))->assertOk()->assertSee('Lê Văn Khách')->assertSee('Nhà phố trung tâm');
        $this->get(route('admin.reports'))->assertOk()
            ->assertSee('Mật độ tin theo phường')
            ->assertSee('N.V.A')
            ->assertSee('1 tin đăng · 1 lịch hẹn xác nhận');
        $this->get(route('admin.audit'))->assertOk()->assertSee('Chưa có nhật ký');
    }

    public function test_property_filters_search_sort_and_paging(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->listing(sprintf('Nhà số %02d', $i), attributes: ['ward' => 'phuong-long-duc']);
        }
        $this->listing('Đất vườn', 'dat', PropertyStatus::SOLD, ['ward' => 'phuong-tra-vinh']);

        $this->get(route('admin.properties', ['category' => 'dat']))
            ->assertSee('Đất vườn')->assertDontSee('Nhà số 01')->assertSee('1/13 tin đăng');
        $this->get(route('admin.properties', ['q' => 'số 1']))
            ->assertSee('Nhà số 10')->assertDontSee('Nhà số 09');

        $first = $this->get(route('admin.properties', ['sort' => 'title', 'dir' => 'asc']))->assertSee('Trang 1/2');
        $first->assertSee('Nhà số 01');
        $this->get(route('admin.properties', ['sort' => 'title', 'dir' => 'asc', 'page' => 2]))
            ->assertSee('Nhà số 12')->assertDontSee('Nhà số 01');
    }

    public function test_creating_a_broker_is_audited(): void
    {
        $this->from(route('admin.brokers'))->post(route('admin.brokers.store'), [
            'username' => 'moigioi2',
            'email' => 'MoiGioi2@congtinland.vn',
            'password' => 'Password123',
            'fullName' => 'Trần Thị Bình',
            'phone' => '0912345678',
        ])->assertRedirect(route('admin.brokers'))->assertSessionHas('notice', 'Đã cấp tài khoản môi giới.');

        $broker = User::where('username', 'moigioi2')->sole();
        $this->assertSame('moigioi2@congtinland.vn', $broker->email);
        $log = AuditLog::sole();
        $this->assertSame(AuditAction::CREATE_BROKER, $log->action);
        $this->assertSame('Trần Thị Bình', $log->target_label);
        $this->assertSame('Cấp tài khoản môi giới mới', $log->detail);

        $this->get(route('admin.audit'))->assertSee('Cấp tài khoản môi giới')->assertSee('Trần Thị Bình');
    }

    public function test_create_broker_rejects_invalid_and_duplicate_input(): void
    {
        $this->from(route('admin.brokers'))->post(route('admin.brokers.store'), [
            'username' => 'ab', 'email' => 'x', 'password' => 'short', 'fullName' => 'A', 'phone' => '123',
        ])->assertRedirect(route('admin.brokers'));
        $this->get(route('admin.brokers'))
            ->assertSee('Dữ liệu không hợp lệ')
            ->assertSee('Tên đăng nhập phải từ 3 đến 50 ký tự')
            ->assertSee('Số điện thoại không hợp lệ');

        $this->from(route('admin.brokers'))->post(route('admin.brokers.store'), [
            'username' => 'moigioi3', 'email' => 'broker@congtinland.vn', 'password' => 'Password123',
            'fullName' => 'B', 'phone' => '0912345678',
        ])->assertSessionHas('error', 'Email đã được đăng ký');
        $this->assertSame(0, AuditLog::count());
    }

    public function test_lock_and_unlock_are_audited_and_the_admin_cannot_be_locked(): void
    {
        $broker = User::findOrFail(AccountSeeder::BROKER_ID);
        $this->from(route('admin.brokers'))
            ->patch(route('admin.users.status', $broker->id), ['status' => 'LOCKED'])
            ->assertSessionHas('notice', 'Đã cập nhật trạng thái tài khoản.');
        $this->assertSame(UserStatus::LOCKED, $broker->fresh()->status);
        $this->from(route('admin.brokers'))->patch(route('admin.users.status', $broker->id), ['status' => 'ACTIVE']);

        $this->assertSame(
            [AuditAction::LOCK_USER, AuditAction::UNLOCK_USER],
            AuditLog::orderBy('timestamp')->get()->pluck('action')->all(),
        );

        $this->from(route('admin.brokers'))
            ->patch(route('admin.users.status', $this->admin()->id), ['status' => 'LOCKED'])
            ->assertSessionHas('error', 'Không thể khoá tài khoản quản trị viên');
    }

    public function test_hiding_a_listing_and_changing_a_viewing_are_audited(): void
    {
        $property = $this->listing('Nhà phố trung tâm');
        $viewing = $this->viewing($property, 'Lê Văn Khách');

        $this->from(route('admin.properties'))
            ->patch(route('admin.properties.status', $property->id), ['status' => 'HIDDEN'])
            ->assertSessionHas('notice', 'Đã gỡ bài đăng khỏi trang công khai.');
        $this->from(route('admin.properties'))
            ->patch(route('admin.properties.status', $property->id), ['status' => 'SOLD'])
            ->assertSessionHas('notice', 'Đã cập nhật trạng thái bài đăng.');
        $this->from(route('admin.viewings'))
            ->patch(route('admin.viewings.status', $viewing->id), ['status' => 'CONFIRMED'])
            ->assertSessionHas('notice', 'Đã cập nhật lịch hẹn.');

        $this->assertSame(PropertyStatus::SOLD, $property->fresh()->status);
        $this->assertSame(AppointmentStatus::CONFIRMED, $viewing->fresh()->status);
        $this->assertSame([
            'Gỡ bài đăng khỏi trang công khai',
            'Đổi trạng thái sang SOLD',
            'Đổi trạng thái lịch hẹn sang CONFIRMED',
        ], AuditLog::orderBy('timestamp')->pluck('detail')->all());
    }

    public function test_csv_exports(): void
    {
        $property = $this->listing('Nhà phố trung tâm', attributes: ['ward' => 'phuong-tra-vinh']);
        $this->viewing($property, 'Lê Văn Khách');

        $properties = $this->get(route('admin.properties', ['export' => 'csv']))->assertOk()->getContent();
        $this->assertStringStartsWith("\u{FEFF}Bài đăng,Môi giới,Phường,Danh mục,Giá,Trạng thái,Ngày tạo,Thao tác\r\n", $properties);
        $this->assertStringContainsString('Nhà phố trung tâm,Nguyễn Văn A,Phường Trà Vinh,Nhà,', $properties);

        $viewings = $this->get(route('admin.viewings', ['export' => 'csv']))->assertOk()->getContent();
        $this->assertStringContainsString('Nhà phố trung tâm,Nguyễn Văn A,Lê Văn Khách,0912345678,', $viewings);

        $brokers = $this->get(route('admin.brokers', ['export' => 'csv']))->assertOk()->getContent();
        $this->assertStringContainsString('Nguyễn Văn A,0901 234 567,broker@congtinland.vn,Hoạt động', $brokers);

        $overview = $this->get(route('admin.overview', ['export' => 'csv']))->assertOk()->getContent();
        $this->assertStringContainsString("Tổng số tin đăng,1", $overview);
    }

    public function test_broker_cannot_reach_admin_actions(): void
    {
        $this->post(route('logout'));
        $this->loginAsBroker();

        $this->get(route('admin.brokers'))->assertForbidden();
        // A rejected form post goes back with the message, like every other non-GET error.
        $this->from(route('broker.dashboard'))
            ->patch(route('admin.users.status', $this->broker()->id), ['status' => 'LOCKED'])
            ->assertRedirect(route('broker.dashboard'))
            ->assertSessionHasErrors(['general' => 'Truy cập bị từ chối']);
        $this->assertSame(UserStatus::ACTIVE, $this->broker()->fresh()->status);
    }

    public function test_the_status_action_only_locks_or_unlocks(): void
    {
        $broker = User::findOrFail(AccountSeeder::BROKER_ID);
        foreach ([$broker, $this->admin()] as $user) {
            $this->from(route('admin.brokers'))
                ->patch(route('admin.users.status', $user->id), ['status' => 'DELETED'])
                ->assertRedirect(route('admin.brokers'))
                ->assertSessionHasErrors(['general' => 'Nội dung yêu cầu không hợp lệ']);
            $this->assertSame(UserStatus::ACTIVE, $user->fresh()->status);
        }
        $this->assertSame(0, AuditLog::count());
    }
}
