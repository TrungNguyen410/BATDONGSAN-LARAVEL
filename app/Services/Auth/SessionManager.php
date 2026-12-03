<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Replaces JWT issue/revoke. The login time is kept in the session as the equivalent of the
 * token's "iat" claim, so password changes and the 24h lifetime can invalidate it.
 */
class SessionManager
{
    public const ISSUED_AT_KEY = 'auth_issued_at';

    public function start(Request $request, User $user): void
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(self::ISSUED_AT_KEY, now()->getTimestamp());
    }

    public function end(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /** Port of JwtService.isTokenValid + UserPrincipal.isEnabled. */
    public function isStillValid(Request $request, User $user): bool
    {
        $issuedAt = $request->session()->get(self::ISSUED_AT_KEY);
        if (! is_int($issuedAt) || ! $user->isActive()) {
            return false;
        }
        $lifetimeSeconds = (int) config('auth.session_absolute_lifetime_minutes') * 60;
        if ($issuedAt + $lifetimeSeconds <= now()->getTimestamp()) {
            return false;
        }

        return $issuedAt >= $user->password_changed_at->getTimestamp();
    }

    public function homePathFor(User $user): string
    {
        return $user->isAdmin() ? route('admin.overview') : route('broker.dashboard');
    }
}
