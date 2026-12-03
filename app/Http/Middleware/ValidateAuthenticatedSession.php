<?php

namespace App\Http\Middleware;

use App\Services\Auth\SessionManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session equivalent of JwtAuthenticationFilter: on every request the logged-in account must still be
 * ACTIVE, the session must be younger than the old JWT lifetime, and must have started after the last
 * password change. Otherwise the request continues as a guest.
 */
class ValidateAuthenticatedSession
{
    public function __construct(private readonly SessionManager $sessions)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $sessionUser = Auth::user();
        if ($sessionUser !== null) {
            // Like loadUserByUsername in the JWT filter: always judge the current database row.
            $user = $sessionUser->fresh();
            if ($user === null || ! $this->sessions->isStillValid($request, $user)) {
                $this->sessions->end($request);
            } else {
                Auth::setUser($user);
            }
        }

        return $next($request);
    }
}
