<?php

namespace App\Services\Property;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\User;

/**
 * Port of the private requireActiveBroker() that PropertyService and MediaService both repeat:
 * missing or not ACTIVE => 401, not a BROKER => 403, no phone on the profile => 422.
 */
class BrokerAccess
{
    public function requireActiveBroker(string $userId): User
    {
        $user = User::find($userId);
        if ($user === null || $user->status !== UserStatus::ACTIVE) {
            throw BusinessException::unauthorized('Yêu cầu đăng nhập');
        }
        if ($user->role !== UserRole::BROKER) {
            throw BusinessException::forbidden('Yêu cầu vai trò môi giới');
        }
        if ($user->phone === null || trim($user->phone) === '') {
            throw BusinessException::unprocessable('Hồ sơ môi giới yêu cầu số điện thoại');
        }

        return $user;
    }
}
