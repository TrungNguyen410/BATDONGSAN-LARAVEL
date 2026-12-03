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
}
