<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\Notification\EmailSender;
use Database\Seeders\AccountSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\RecordingEmailSender;
use Tests\TestCase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected const ADMIN_EMAIL = 'admin@congtinland.vn';

    protected const BROKER_EMAIL = 'broker@congtinland.vn';

    protected const PASSWORD = 'password';

    protected RecordingEmailSender $mail;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, AccountSeeder::class]);
        $this->mail = new RecordingEmailSender();
        $this->app->instance(EmailSender::class, $this->mail);
    }

    protected function broker(): User
    {
        return User::where('email', self::BROKER_EMAIL)->firstOrFail();
    }

    protected function admin(): User
    {
        return User::where('email', self::ADMIN_EMAIL)->firstOrFail();
    }

    protected function attemptLogin(string $email, string $password = self::PASSWORD)
    {
        return $this->from(route('login'))->post(route('login.attempt'), compact('email', 'password'));
    }

    /** Logs in through the real flow so the session carries its issue time. */
    protected function loginAsBroker(): void
    {
        $this->attemptLogin(self::BROKER_EMAIL)->assertRedirect(route('broker.dashboard'));
    }

    protected function loginAsAdmin(): void
    {
        $this->attemptLogin(self::ADMIN_EMAIL)->assertRedirect(route('login.mfa'));
        $this->post(route('login.mfa.verify'), [
            'email' => self::ADMIN_EMAIL,
            'otp_code' => $this->mail->lastOtpFor(self::ADMIN_EMAIL),
        ])->assertRedirect(route('admin.overview'));
    }
}
