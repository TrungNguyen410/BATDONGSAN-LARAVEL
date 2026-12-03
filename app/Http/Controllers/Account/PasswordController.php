<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ChangePasswordRequest;
use App\Services\Auth\SessionManager;
use App\Services\User\PasswordChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Port of PATCH /users/me/password (any signed-in role). */
class PasswordController extends Controller
{
    public function __construct(
        private readonly PasswordChangeService $passwords,
        private readonly SessionManager $sessions,
    ) {
    }

    public function edit(): View
    {
        return view('account.password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $this->passwords->change($request->user(), $request->string('current_password'), $request->string('new_password'));
        // Java revokes the token used for the request and every older token via password_changed_at.
        $this->sessions->end($request);

        return redirect()->route('login')->with('status', 'Đổi mật khẩu thành công. Vui lòng đăng nhập lại.');
    }
}
