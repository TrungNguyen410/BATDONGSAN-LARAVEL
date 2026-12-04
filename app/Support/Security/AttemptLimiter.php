<?php

namespace App\Support\Security;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Port of Java's RateLimiter.tryAcquire: a fixed window that starts at the first hit.
 * Every call counts; returns false once the count exceeds the limit. Fails open like RedisRateLimiter.
 */
class AttemptLimiter
{
    public function tryAcquire(string $key, int $limit, int $windowSeconds): bool
    {
        try {
            return RateLimiter::hit('rate-limit:'.$key, $windowSeconds) <= $limit;
        } catch (Throwable $exception) {
            Log::warning('Cache unavailable, failing open on rate limit check', ['key' => $key, 'exception' => $exception]);

            return true;
        }
    }

    /** True once tryAcquire has been called $limit times in the current window. Does not count as a hit. */
    public function isExhausted(string $key, int $limit): bool
    {
        try {
            return RateLimiter::tooManyAttempts('rate-limit:'.$key, $limit);
        } catch (Throwable $exception) {
            Log::warning('Cache unavailable, failing open on rate limit check', ['key' => $key, 'exception' => $exception]);

            return false;
        }
    }

    public function clear(string $key): void
    {
        try {
            RateLimiter::clear('rate-limit:'.$key);
        } catch (Throwable $exception) {
            Log::warning('Cache unavailable, could not clear rate limit', ['key' => $key, 'exception' => $exception]);
        }
    }
}
