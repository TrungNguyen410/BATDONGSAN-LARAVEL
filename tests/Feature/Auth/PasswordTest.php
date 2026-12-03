<?php

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;
use Illuminate\Support\Facades\Hash;

class PasswordTest extends AuthTestCase
{
    public function test_forgot_password_answers_the_same_for_unknown_emails(): void
    {
        $this->post(route('password.forgot.send'), ['email' => 'nobody@congtinland.vn'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('status', 'Nếu email tồn tại, mã OTP đã được gửi.');

        $this->assertSame([], $this->mail->sent);
    }

    public function test_reset_password_with_the_emailed_otp(): void
    {
        $this->post(route('password.forgot.send'), ['email' => self::BROKER_EMAIL])
            ->assertSessionHas('status', 'Nếu email tồn tại, mã OTP đã được gửi.');
        $this->get(route('password.reset'))->assertSee(self::BROKER_EMAIL);
        $otp = $this->mail->lastOtpFor(self::BROKER_EMAIL);

        $this->post(route('password.reset.update'), [
            'email' => self::BROKER_EMAIL,
            'otp_code' => $otp,
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'))->assertSessionHas('status', 'Mật khẩu đã được đặt lại.');

        $this->assertTrue(Hash::check('new-password-123', $this->broker()->password_hash));
        $this->attemptLogin(self::BROKER_EMAIL, 'new-password-123')->assertRedirect(route('broker.dashboard'));
    }

    public function test_reset_with_a_wrong_otp_keeps_the_old_password(): void
    {
        $this->post(route('password.forgot.send'), ['email' => self::BROKER_EMAIL]);
        $otp = $this->mail->lastOtpFor(self::BROKER_EMAIL);

        $this->from(route('password.reset'))->post(route('password.reset.update'), [
            'email' => self::BROKER_EMAIL,
            'otp_code' => $otp === '000000' ? '111111' : '000000',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors(['general' => 'Mã OTP không hợp lệ hoặc đã hết hạn']);

        $this->assertTrue(Hash::check(self::PASSWORD, $this->broker()->password_hash));
    }

    public function test_reset_validation_messages(): void
    {
        $this->post(route('password.reset.update'), [
            'email' => self::BROKER_EMAIL,
            'otp_code' => '12ab',
            'new_password' => 'short',
            'new_password_confirmation' => 'other',
        ])->assertSessionHasErrors([
            'otp_code' => 'Mã OTP phải gồm 6 chữ số',
            'new_password' => 'Mật khẩu mới phải có ít nhất 8 ký tự',
        ]);
    }

    public function test_fourth_forgot_password_request_within_15_minutes_is_throttled(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('password.forgot.send'), ['email' => self::BROKER_EMAIL])->assertSessionHas('status');
        }

        $this->from(route('password.forgot'))
            ->post(route('password.forgot.send'), ['email' => self::BROKER_EMAIL])
            ->assertSessionHasErrors(['general' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.']);
        $this->assertSame(3, $this->mail->countTo(self::BROKER_EMAIL));
    }

    public function test_reset_works_for_a_locked_account_like_the_java_service(): void
    {
        $this->broker()->forceFill(['status' => UserStatus::LOCKED])->save();
        $this->post(route('password.forgot.send'), ['email' => self::BROKER_EMAIL]);

        $this->post(route('password.reset.update'), [
            'email' => self::BROKER_EMAIL,
            'otp_code' => $this->mail->lastOtpFor(self::BROKER_EMAIL),
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])->assertSessionHas('status', 'Mật khẩu đã được đặt lại.');
    }

    public function test_change_password_requires_the_current_password(): void
    {
        $this->loginAsBroker();

        $this->from(route('account.password'))->patch(route('account.password.update'), [
            'current_password' => 'not-the-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors(['general' => 'Mật khẩu hiện tại không đúng']);

        $this->assertAuthenticated();
    }

    public function test_change_password_checks_the_confirmation(): void
    {
        $this->loginAsBroker();

        $this->patch(route('account.password.update'), [
            'current_password' => self::PASSWORD,
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'different-123',
        ])->assertSessionHasErrors(['new_password' => 'Mật khẩu mới không khớp.']);
    }

    public function test_change_password_signs_the_user_out_and_the_new_password_works(): void
    {
        $this->loginAsBroker();

        $this->patch(route('account.password.update'), [
            'current_password' => self::PASSWORD,
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->attemptLogin(self::BROKER_EMAIL, self::PASSWORD)->assertSessionHasErrors('general');
        $this->attemptLogin(self::BROKER_EMAIL, 'new-password-123')->assertRedirect(route('broker.dashboard'));
    }

    public function test_admin_can_open_the_change_password_page(): void
    {
        $this->loginAsAdmin();

        $this->get(route('account.password'))->assertOk()->assertSee('Đổi mật khẩu');
    }

    public function test_guest_cannot_change_password(): void
    {
        $this->get(route('account.password'))->assertRedirect(route('login'));
    }

    public function test_new_passwords_and_otp_codes_are_never_flashed_back_into_the_session(): void
    {
        $this->post(route('password.reset.update'), [
            'email' => self::BROKER_EMAIL,
            'otp_code' => '123456',
            'new_password' => 'SecretPass123',
            'new_password_confirmation' => 'Different999',
        ])->assertSessionHasErrors('new_password');
        $this->assertSame(['email' => self::BROKER_EMAIL], session()->getOldInput());

        $this->loginAsBroker();
        $this->patch(route('account.password.update'), [
            'current_password' => self::PASSWORD,
            'new_password' => 'NewSecret1',
            'new_password_confirmation' => 'Mismatch22',
        ])->assertSessionHasErrors('new_password');
        $old = session()->getOldInput();
        $this->assertArrayNotHasKey('new_password', $old);
        $this->assertArrayNotHasKey('new_password_confirmation', $old);
        $this->assertArrayNotHasKey('current_password', $old);
    }
}
