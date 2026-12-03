<?php

namespace Tests\Feature\Broker;

use App\Enums\AppointmentStatus;
use App\Enums\PropertyStatus;
use Illuminate\Http\UploadedFile;

/** #/broker/dashboard, #/broker/viewings and #/broker/settings. */
class WorkspaceTest extends BrokerTestCase
{
    public function test_listings_without_a_cover_show_a_placeholder_and_statuses_are_vietnamese(): void
    {
        $listing = $this->listing('Nhà chưa có ảnh', attributes: ['ward' => 'phuong-tra-vinh']);
        $this->viewing($listing, 'Khách chờ');
        $this->viewing($listing, 'Khách đã hẹn', AppointmentStatus::CONFIRMED);

        foreach ([route('broker.dashboard'), route('broker.properties')] as $url) {
            $html = $this->get($url)->assertOk()->assertSee('Chưa có ảnh')->getContent();
            $this->assertDoesNotMatchRegularExpression('/<img\b[^>]*\ssrc=""/i', $html, $url);
        }
        $this->get(route('broker.dashboard'))
            ->assertSee('Chờ xác nhận')
            ->assertSee('Đã xác nhận')
            ->assertDontSee('>PENDING<', false)
            ->assertDontSee('>CONFIRMED<', false);
    }

    public function test_overview_shows_stats_charts_upcoming_viewings_and_recent_listings(): void
    {
        $house = $this->listing('Nhà phố trung tâm', attributes: ['ward' => 'phuong-tra-vinh']);
        $this->listing('Đất vườn', 'dat', PropertyStatus::SOLD);
        $this->viewing($house, 'Lê Văn Khách');

        $this->get(route('broker.dashboard'))
            ->assertOk()
            ->assertSee('Bảng điều khiển')
            ->assertSee('Tin đăng đang hoạt động')
            ->assertSee('Hoạt động môi giới theo ngày')
            ->assertSee('Lê Văn Khách')
            ->assertSee('Bất động sản ·')
            ->assertSee('Nhà phố trung tâm')
            ->assertSee('Tin đăng theo phường')
            ->assertSee('Sẵn sàng hiển thị')
            ->assertSee('1 lịch hẹn chờ xác nhận');
    }

    public function test_date_range_pills_keep_the_choice_in_the_query(): void
    {
        $this->get(route('broker.dashboard', ['range' => '7d']))
            ->assertOk()
            ->assertSee('date-range-pill is-active', false)
            ->assertSee('range=30d', false);

        $this->get(route('broker.dashboard', ['range' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('value="2026-11-01"', false);
    }

    public function test_viewings_page_lists_requests_and_updates_only_own_ones(): void
    {
        $mine = $this->viewing($this->listing('Nhà của tôi'), 'Khách của tôi');
        $theirs = $this->viewing($this->listing('Nhà khác', broker: $this->otherBroker()), 'Khách người khác');

        $this->get(route('broker.viewings'))
            ->assertOk()
            ->assertSee('Khách của tôi')
            ->assertDontSee('Khách người khác')
            ->assertSee('Bài đăng không xác định')
            ->assertSee('1 yêu cầu');

        $this->from(route('broker.viewings'))
            ->patch(route('broker.viewings.status', $mine->id), ['status' => 'CONFIRMED'])
            ->assertRedirect(route('broker.viewings'))
            ->assertSessionMissing('error');
        $this->assertSame(AppointmentStatus::CONFIRMED, $mine->fresh()->status);

        $this->from(route('broker.viewings'))
            ->patch(route('broker.viewings.status', $theirs->id), ['status' => 'CANCELLED'])
            ->assertSessionHas('error', 'Không tìm thấy lịch hẹn');
        $this->assertSame(AppointmentStatus::PENDING, $theirs->fresh()->status);
    }

    public function test_settings_update_the_profile_and_avatar(): void
    {
        $this->from(route('broker.settings'))
            ->patch(route('broker.profile.update'), [
                'fullName' => 'Nguyễn Văn An',
                'phone' => '0912345678',
                'facebookUrl' => '',
                'tiktokUrl' => 'https://tiktok.com/@an',
                'avatar' => UploadedFile::fake()->image('me.png', 200, 200),
            ])
            ->assertRedirect(route('broker.settings'))
            ->assertSessionHas('notice', 'Đã cập nhật hồ sơ môi giới.');

        $broker = $this->broker();
        $this->assertSame('Nguyễn Văn An', $broker->full_name);
        $this->assertSame('0912345678', $broker->phone);
        $this->assertStringStartsWith('/media/users/'.$broker->id.'/', $broker->avatar_url);

        $this->get(route('broker.settings'))->assertSee('Nguyễn Văn An')->assertSee($broker->avatar_url);
    }

    public function test_settings_reject_an_invalid_phone_with_the_java_message(): void
    {
        $this->from(route('broker.settings'))
            ->patch(route('broker.profile.update'), ['fullName' => 'A', 'phone' => '12345'])
            ->assertRedirect(route('broker.settings'));

        $this->get(route('broker.settings'))
            ->assertSee('Dữ liệu không hợp lệ')
            ->assertSee('value="12345"', false);
        $this->assertSame('0901 234 567', $this->broker()->phone);
    }

    public function test_password_errors_show_beside_the_password_form(): void
    {
        $this->from(route('broker.settings'))
            ->patch(route('account.password.update'), [
                '_form' => 'password',
                'current_password' => 'wrong-password',
                'new_password' => 'NewPassword1!',
                'new_password_confirmation' => 'NewPassword1!',
            ])
            ->assertRedirect(route('broker.settings'));

        $page = $this->get(route('broker.settings'))->assertOk();
        $page->assertSee('<p class="form-error">', false);
        $page->assertDontSee('alert alert-error', false);
    }
}
