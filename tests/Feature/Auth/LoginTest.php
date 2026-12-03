<?php

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;

class LoginTest extends AuthTestCase
{
    public function test_broker_logs_in_directly_and_lands_on_the_dashboard(): void
    {
        $this->attemptLogin(' BROKER@congtinland.vn ')->assertRedirect(route('broker.dashboard'));

        $this->assertAuthenticatedAs($this->broker());
        $this->assertSame(0, count($this->mail->sent));
    }

    public function test_admin_login_requires_the_emailed_otp(): void
    {
        $this->attemptLogin(self::ADMIN_EMAIL)->assertRedirect(route('login.mfa'));
        $this->assertGuest();

        $otp = $this->mail->lastOtpFor(self::ADMIN_EMAIL);
        $this->assertNotNull($otp);
        $this->assertSame('Mã xác minh đăng nhập - Công Tín Land', $this->mail->sent[0]['subject']);

        $this->post(route('login.mfa.verify'), ['email' => self::ADMIN_EMAIL, 'otp_code' => $otp])
            ->assertRedirect(route('admin.overview'));
        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_wrong_admin_otp_is_rejected_and_can_be_retried(): void
    {
        $this->attemptLogin(self::ADMIN_EMAIL);
        $otp = $this->mail->lastOtpFor(self::ADMIN_EMAIL);
        $wrong = $otp === '000000' ? '111111' : '000000';

        $this->from(route('login.mfa'))
            ->post(route('login.mfa.verify'), ['email' => self::ADMIN_EMAIL, 'otp_code' => $wrong])
            ->assertRedirect(route('login.mfa'))
            ->assertSessionHasErrors(['general' => 'Mã OTP không hợp lệ hoặc đã hết hạn']);
        $this->assertGuest();

        $this->post(route('login.mfa.verify'), ['email' => self::ADMIN_EMAIL, 'otp_code' => $otp])
            ->assertRedirect(route('admin.overview'));
    }

    public function test_admin_otp_is_single_use(): void
    {
        $this->loginAsAdmin();
        $otp = $this->mail->lastOtpFor(self::ADMIN_EMAIL);
        $this->post(route('logout'));

        $this->from(route('login.mfa'))
            ->post(route('login.mfa.verify'), ['email' => self::ADMIN_EMAIL, 'otp_code' => $otp])
            ->assertSessionHasErrors(['general' => 'Mã OTP không hợp lệ hoặc đã hết hạn']);
        $this->assertGuest();
    }

    public function test_admin_otp_expires_after_five_minutes(): void
    {
        $this->attemptLogin(self::ADMIN_EMAIL);
        $otp = $this->mail->lastOtpFor(self::ADMIN_EMAIL);

        $this->travel(5)->minutes();
        $this->travel(1)->seconds();

        $this->post(route('login.mfa.verify'), ['email' => self::ADMIN_EMAIL, 'otp_code' => $otp])
            ->assertSessionHasErrors('general');
        $this->assertGuest();
    }

    public function test_fourth_admin_login_within_15_minutes_is_throttled_but_still_mails_a_code(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->attemptLogin(self::ADMIN_EMAIL)->assertRedirect(route('login.mfa'));
        }

        $this->attemptLogin(self::ADMIN_EMAIL)
            ->assertSessionHasErrors(['general' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.']);
        // Java generates and mails the code before checking the request limit.
        $this->assertSame(4, $this->mail->countTo(self::ADMIN_EMAIL));
    }

    public function test_wrong_password_shows_the_generic_message(): void
    {
        $this->attemptLogin(self::BROKER_EMAIL, 'wrong-password')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['general' => 'Email hoặc mật khẩu không đúng'])
            ->assertSessionHasInput('email', self::BROKER_EMAIL);
        $this->assertGuest();
    }

    public function test_unknown_email_shows_the_same_message(): void
    {
        $this->attemptLogin('nobody@congtinland.vn')
            ->assertSessionHasErrors(['general' => 'Email hoặc mật khẩu không đúng']);
    }

    public function test_locked_and_deleted_accounts_cannot_log_in(): void
    {
        foreach ([UserStatus::LOCKED, UserStatus::DELETED] as $status) {
            $this->broker()->forceFill(['status' => $status])->save();

            $this->attemptLogin(self::BROKER_EMAIL)
                ->assertSessionHasErrors(['general' => 'Email hoặc mật khẩu không đúng']);
            $this->assertGuest();
        }
    }

    public function test_sixth_failed_login_for_an_account_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->attemptLogin(self::BROKER_EMAIL, 'wrong-password')
                ->assertSessionHasErrors(['general' => 'Email hoặc mật khẩu không đúng']);
        }

        $this->attemptLogin(self::BROKER_EMAIL, 'wrong-password')
            ->assertSessionHasErrors(['general' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.']);
    }

    public function test_correct_password_is_refused_until_the_lockout_window_ends(): void
    {
        // Otherwise the lockout would only tell a password guesser which guesses were wrong.
        for ($i = 0; $i < 5; $i++) {
            $this->attemptLogin(self::BROKER_EMAIL, 'wrong-password');
        }

        $this->attemptLogin(self::BROKER_EMAIL)
            ->assertSessionHasErrors(['general' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.']);
        $this->assertGuest();

        $this->travel(15)->minutes();
        $this->travel(1)->seconds();
        $this->attemptLogin(self::BROKER_EMAIL)->assertRedirect(route('broker.dashboard'));
    }

    public function test_a_successful_login_clears_the_failed_attempts(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->attemptLogin(self::BROKER_EMAIL, 'wrong-password');
        }
        $this->attemptLogin(self::BROKER_EMAIL)->assertRedirect(route('broker.dashboard'));
        $this->post(route('logout'));
        $this->travel(61)->seconds(); // past the per-IP minute

        for ($i = 0; $i < 4; $i++) {
            $this->attemptLogin(self::BROKER_EMAIL, 'wrong-password');
        }
        $this->attemptLogin(self::BROKER_EMAIL)->assertRedirect(route('broker.dashboard'));
    }

    public function test_login_form_validation_messages(): void
    {
        $this->attemptLogin('not-an-email', 'short')
            ->assertSessionHasErrors([
                'email' => 'Email không hợp lệ',
                'password' => 'Mật khẩu cần ít nhất 8 ký tự.',
            ]);
    }

    public function test_eleventh_login_post_from_one_ip_within_a_minute_is_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->attemptLogin("user{$i}@congtinland.vn", 'wrong-password')
                ->assertSessionHasErrors(['general' => 'Email hoặc mật khẩu không đúng']);
        }

        $this->attemptLogin('user10@congtinland.vn', 'wrong-password')
            ->assertSessionHasErrors(['general' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.']);
    }

    public function test_logged_in_user_sees_the_already_signed_in_card(): void
    {
        $this->loginAsBroker();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Bạn đã đăng nhập')
            ->assertSee(route('broker.dashboard'));
    }

    public function test_logout_ends_the_session(): void
    {
        $this->loginAsBroker();

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
        $this->get(route('broker.dashboard'))->assertRedirect(route('login'));
    }

    public function test_mfa_page_without_a_pending_login_goes_back_to_login(): void
    {
        $this->get(route('login.mfa'))->assertRedirect(route('login'));
    }
}
