<?php

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\Security\AttemptLimiter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/** Port of AuthService.login. */
class AuthService
{
    private const MAX_FAILED_LOGINS_PER_ACCOUNT = 5;

    private const ACCOUNT_LOCKOUT_WINDOW_SECONDS = 15 * 60;

    public function __construct(
        private readonly AttemptLimiter $limiter,
        private readonly LoginMfaService $mfa,
    ) {
    }

    public function login(string $email, string $password): LoginResult
    {
        $email = mb_strtolower(trim($email));
        $user = User::where('email', $email)->first();

        // Spring's DaoAuthenticationProvider rejects unknown, disabled (LOCKED/DELETED) and wrong-password
        // logins the same way, and only failed attempts count towards the per-account lockout.
        if ($user === null || ! $user->isActive() || ! Hash::check($password, $user->password_hash)) {
            Log::warning('Login failed', ['email' => $email]);
            if (! $this->limiter->tryAcquire('login-account:'.$email, self::MAX_FAILED_LOGINS_PER_ACCOUNT, self::ACCOUNT_LOCKOUT_WINDOW_SECONDS)) {
                throw BusinessException::tooManyRequests();
            }
            throw BusinessException::unauthorized('Email hoặc mật khẩu không đúng');
        }

        if (Hash::needsRehash($user->password_hash)) {
            // Like UserDetailsPasswordService.updatePassword: upgrades the hash without touching password_changed_at.
            $user->forceFill(['password_hash' => Hash::make($password)])->save();
        }

        if ($user->role === UserRole::ADMIN) {
            $this->mfa->requestOtp($user);

            return LoginResult::mfaChallenge();
        }

        return LoginResult::authenticated($user);
    }
}
