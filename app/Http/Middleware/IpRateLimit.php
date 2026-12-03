<?php

namespace App\Http\Middleware;

use App\Exceptions\BusinessException;
use App\Support\Security\AttemptLimiter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Port of AuthRateLimitFilter: per-IP limits per one-minute window. Specific route groups get their own
 * budget; every other request shares a global fallback budget so no path is unlimited.
 */
class IpRateLimit
{
    private const WINDOW_SECONDS = 60;

    private const DEFAULT_LIMIT = 10;

    private const SEARCH_LIMIT = 60;

    private const GLOBAL_FALLBACK_LIMIT = 300;

    private const GLOBAL_FALLBACK_GROUP = '__fallback__';

    /** route name => [HTTP method, limit]. Java paths are noted for the mapping. */
    private const RATE_LIMITED_ROUTES = [
        'login.attempt' => ['POST', self::DEFAULT_LIMIT],              // POST /auth/login
        'login.mfa.verify' => ['POST', self::DEFAULT_LIMIT],           // POST /auth/login/verify-otp
        'viewings.request-otp' => ['POST', self::DEFAULT_LIMIT],       // POST /properties/*/viewings/request-otp
        'viewings.verify-otp' => ['POST', self::DEFAULT_LIMIT],        // POST /properties/*/viewings/verify-otp
        'properties.search' => ['GET', self::SEARCH_LIMIT],            // GET /properties (search page)
        'api.properties.search' => ['GET', self::SEARCH_LIMIT],        // GET /properties (JSON)
        'password.forgot.send' => ['POST', self::DEFAULT_LIMIT],       // POST /auth/forgot-password
        'password.reset.update' => ['POST', self::DEFAULT_LIMIT],      // POST /auth/reset-password
    ];

    /** Routes that are one endpoint in Java share one budget. */
    private const SHARED_GROUPS = [
        'api.properties.search' => 'properties.search',
    ];

    public function __construct(private readonly AttemptLimiter $limiter)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();
        $rule = $routeName !== null ? (self::RATE_LIMITED_ROUTES[$routeName] ?? null) : null;
        $specificRuleApplies = $rule !== null && $request->isMethod($rule[0]);

        [$group, $limit] = $specificRuleApplies
            ? [self::SHARED_GROUPS[$routeName] ?? $routeName, $rule[1]]
            : [self::GLOBAL_FALLBACK_GROUP, self::GLOBAL_FALLBACK_LIMIT];

        if (! $this->limiter->tryAcquire('ip:'.$request->ip().':'.$group, $limit, self::WINDOW_SECONDS)) {
            throw BusinessException::tooManyRequests();
        }

        return $next($request);
    }
}
