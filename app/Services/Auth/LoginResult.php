<?php

namespace App\Services\Auth;

use App\Models\User;

/** Port of LoginResponse: either an authenticated user or an MFA challenge (ADMIN accounts). */
final class LoginResult
{
    private function __construct(
        public readonly ?User $user,
        public readonly bool $mfaRequired,
    ) {
    }

    public static function authenticated(User $user): self
    {
        return new self($user, false);
    }

    public static function mfaChallenge(): self
    {
        return new self(null, true);
    }
}
