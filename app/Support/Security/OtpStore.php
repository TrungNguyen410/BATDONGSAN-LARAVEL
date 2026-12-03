<?php

namespace App\Support\Security;

use App\Exceptions\BusinessException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Port of Java's OtpStore (RedisOtpStore semantics): 6-digit codes, a new code replaces the old one,
 * a correct code is consumed (single use), a wrong code is kept so the user can retry within the TTL.
 * Fails closed when the cache is unavailable.
 */
class OtpStore
{
    private const KEY_PREFIX = 'otp:';

    public function generate(string $key, int $ttlSeconds): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        try {
            $this->cache()->put(self::KEY_PREFIX.$key, $code, $ttlSeconds);
        } catch (Throwable $exception) {
            Log::error('Cache unavailable, cannot generate OTP', ['key' => $key, 'exception' => $exception]);
            throw BusinessException::serviceUnavailable('Không thể gửi mã xác minh lúc này, vui lòng thử lại sau.');
        }

        return $code;
    }

    public function verify(string $key, ?string $code): bool
    {
        if ($code === null) {
            return false;
        }
        $cacheKey = self::KEY_PREFIX.$key;
        try {
            // The lock makes check-and-delete atomic so one correct code cannot be used twice concurrently.
            return Cache::lock('otp-lock:'.$key, 5)->block(3, function () use ($cacheKey, $code) {
                $stored = $this->cache()->get($cacheKey);
                if (! is_string($stored) || ! hash_equals($stored, $code)) {
                    return false;
                }
                $this->cache()->forget($cacheKey);

                return true;
            });
        } catch (Throwable $exception) {
            Log::error('Cache unavailable, failing closed on OTP verification', ['key' => $key, 'exception' => $exception]);

            return false;
        }
    }

    private function cache(): Repository
    {
        return Cache::store();
    }
}
