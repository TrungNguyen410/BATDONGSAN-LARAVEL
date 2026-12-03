<?php

namespace App\Http\Controllers\Broker;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Services\User\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

/**
 * saveProfile() of BrokerDashboard.jsx: PATCH /users/me, then POST /users/me/avatar when a new picture
 * was chosen. A failing avatar upload leaves the profile change saved, as the two calls did.
 */
class ProfileController extends Controller
{
    public function __invoke(UpdateProfileRequest $request, ProfileService $profiles): RedirectResponse
    {
        $userId = $request->user()->id;
        try {
            $profiles->updateCurrentProfile($userId, $request->only(['fullName', 'phone', 'facebookUrl', 'tiktokUrl']));
            $avatar = $request->file('avatar');
            if ($avatar instanceof UploadedFile) {
                $profiles->uploadAvatar($userId, $avatar);
            }
        } catch (BusinessException $exception) {
            return back()->withInput()->with('error', $exception->getMessage() ?: 'Không cập nhật được hồ sơ.');
        }

        return back()->with('notice', 'Đã cập nhật hồ sơ môi giới.');
    }
}
