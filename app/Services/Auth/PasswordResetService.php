<?php

namespace App\Services\Auth;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Support\Notification\EmailSender;
use App\Support\Security\AttemptLimiter;
use App\Support\Security\OtpStore;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Port of PasswordResetService: forgot-password OTP by email. */
class PasswordResetService
{
    private const OTP_TTL_SECONDS = 10 * 60;

    private const REQUEST_LIMIT = 3;

    private const REQUEST_WINDOW_SECONDS = 15 * 60;

    private const VERIFY_LIMIT = 5;

    private const VERIFY_WINDOW_SECONDS = 10 * 60;

    public const GENERIC_SUCCESS_MESSAGE = 'Nếu email tồn tại, mã OTP đã được gửi.';

    public const RESET_SUCCESS_MESSAGE = 'Mật khẩu đã được đặt lại.';

    private const INVALID_OTP_MESSAGE = 'Mã OTP không hợp lệ hoặc đã hết hạn';

    public function __construct(
        private readonly OtpStore $otpStore,
        private readonly AttemptLimiter $limiter,
        private readonly EmailSender $emailSender,
    ) {
    }

    public function forgotPassword(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (! $this->limiter->tryAcquire('password-reset-request:'.$email, self::REQUEST_LIMIT, self::REQUEST_WINDOW_SECONDS)) {
            throw BusinessException::tooManyRequests();
        }
        if (User::where('email', $email)->exists()) {
            try {
                $code = $this->otpStore->generate('password-reset:'.$email, self::OTP_TTL_SECONDS);
                $this->emailSender->send(
                    $email,
                    'Mã OTP khôi phục mật khẩu - Công Tín Land',
                    'Mã OTP khôi phục mật khẩu của bạn là: '.$code
                        .'. Mã có hiệu lực trong 10 phút. Nếu bạn không yêu cầu, vui lòng bỏ qua email này.',
                );
            } catch (Throwable $exception) {
                Log::error('Failed to generate/send password reset OTP', ['email' => $email, 'exception' => $exception]);
            }
        }

        return self::GENERIC_SUCCESS_MESSAGE;
    }

    public function resetPassword(string $email, string $otpCode, string $newPassword): string
    {
        $email = mb_strtolower(trim($email));
        if (! $this->limiter->tryAcquire('password-reset-verify:'.$email, self::VERIFY_LIMIT, self::VERIFY_WINDOW_SECONDS)) {
            throw BusinessException::tooManyRequests();
        }
        if (! $this->otpStore->verify('password-reset:'.$email, $otpCode)) {
            throw BusinessException::badRequest(self::INVALID_OTP_MESSAGE);
        }
        $user = User::where('email', $email)->first();
        if ($user === null) {
            throw BusinessException::badRequest(self::INVALID_OTP_MESSAGE);
        }
        $user->forceFill([
            'password_hash' => Hash::make($newPassword),
            'password_changed_at' => now(),
        ])->save();

        return self::RESET_SUCCESS_MESSAGE;
    }
}
