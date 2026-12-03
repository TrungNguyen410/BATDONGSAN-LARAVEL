<?php

namespace App\Http\Middleware;

use App\Exceptions\BusinessException;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Equivalent of @PreAuthorize("hasRole('X')"). Usage: ->middleware('role:ADMIN') or 'role:BROKER,ADMIN'. */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException('Yêu cầu đăng nhập');
        }
        if (! in_array($user->role->value, $roles, true)) {
            throw BusinessException::forbidden();
        }

        return $next($request);
    }
}
