<?php

namespace App\Services\User;

use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/** Port of UserProfileService.changePassword. */
class PasswordChangeService
{
    public function change(User $user, string $currentPassword, string $newPassword): void
    {
        $user = User::find($user->id) ?? throw BusinessException::notFound('Không tìm thấy người dùng');
        if (! Hash::check($currentPassword, $user->password_hash)) {
            throw BusinessException::badRequest('Mật khẩu hiện tại không đúng');
        }
        $user->forceFill([
            'password_hash' => Hash::make($newPassword),
            'password_changed_at' => now(),
        ])->save();
        Log::info('Password changed', ['userId' => $user->id]);
    }
}
