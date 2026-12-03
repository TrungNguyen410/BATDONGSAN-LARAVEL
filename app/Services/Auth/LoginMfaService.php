<?php

namespace App\Services\Auth;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\Notification\EmailSender;
use App\Support\Security\AttemptLimiter;
use App\Support\Security\OtpStore;
use Illuminate\Support\Facades\Log;

/** Port of LoginMfaService: email OTP second step for ADMIN logins. */
class LoginMfaService
{
    private const OTP_TTL_SECONDS = 5 * 60;

    private const REQUEST_LIMIT = 3;

    private const REQUEST_WINDOW_SECONDS = 15 * 60;

    private const VERIFY_LIMIT = 5;

    private const VERIFY_WINDOW_SECONDS = 10 * 60;

    private const INVALID_OTP_MESSAGE = 'Mã OTP không hợp lệ hoặc đã hết hạn';

    public function __construct(
        private readonly OtpStore $otpStore,
        private readonly AttemptLimiter $limiter,
        private readonly EmailSender $emailSender,
    ) {
    }

    public function requestOtp(User $user): void
    {
        $email = $user->email;
        $code = $this->otpStore->generate('login-mfa:'.$email, self::OTP_TTL_SECONDS);
        $this->emailSender->send(
            $email,
            'Mã xác minh đăng nhập - Công Tín Land',
            'Mã xác minh đăng nhập của bạn là: '.$code
                .'. Mã có hiệu lực trong 5 phút. Nếu bạn không yêu cầu, vui lòng bỏ qua email này.',
        );
        // Same order as the Java code: the code is generated and mailed before the request limit is checked.
        if (! $this->limiter->tryAcquire('login-mfa-request:'.$email, self::REQUEST_LIMIT, self::REQUEST_WINDOW_SECONDS)) {
            throw BusinessException::tooManyRequests();
        }
        Log::info('Login MFA OTP sent', ['email' => $email]);
    }

    public function verifyOtp(string $email, string $otpCode): User
    {
        $email = mb_strtolower(trim($email));
        if (! $this->limiter->tryAcquire('login-mfa-verify:'.$email, self::VERIFY_LIMIT, self::VERIFY_WINDOW_SECONDS)) {
            throw BusinessException::tooManyRequests();
        }
        if (! $this->otpStore->verify('login-mfa:'.$email, $otpCode)) {
            Log::warning('Login MFA verification failed', ['email' => $email]);
            throw BusinessException::unauthorized(self::INVALID_OTP_MESSAGE);
        }
        $user = User::where('email', $email)->first();
        if ($user === null) {
            throw BusinessException::unauthorized(self::INVALID_OTP_MESSAGE);
        }
        Log::info('Login MFA verified successfully', ['email' => $email]);

        return $user;
    }
}
