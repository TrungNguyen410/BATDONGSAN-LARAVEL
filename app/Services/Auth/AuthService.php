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
        $lockoutKey = 'login-account:'.$email;

        // Unlike Java, a locked-out account refuses the correct password too, before it is checked:
        // otherwise the lockout only tells a guesser that the 429 answers were wrong guesses.
        if ($this->limiter->isExhausted($lockoutKey, self::MAX_FAILED_LOGINS_PER_ACCOUNT)) {
            Log::warning('Login refused during account lockout', ['email' => $email]);
            throw BusinessException::tooManyRequests();
        }

        $user = User::where('email', $email)->first();

        // Spring's DaoAuthenticationProvider rejects unknown, disabled (LOCKED/DELETED) and wrong-password
        // logins the same way; only failed attempts count towards the per-account lockout.
        if ($user === null || ! $user->isActive() || ! Hash::check($password, $user->password_hash)) {
            Log::warning('Login failed', ['email' => $email]);
            if (! $this->limiter->tryAcquire($lockoutKey, self::MAX_FAILED_LOGINS_PER_ACCOUNT, self::ACCOUNT_LOCKOUT_WINDOW_SECONDS)) {
                throw BusinessException::tooManyRequests();
            }
            throw BusinessException::unauthorized('Email hoặc mật khẩu không đúng');
        }
        $this->limiter->clear($lockoutKey);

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
