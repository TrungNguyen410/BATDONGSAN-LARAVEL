<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Port of AuthController forgot-password / reset-password. */
class PasswordResetController extends Controller
{
    private const RESET_EMAIL_KEY = 'reset_email';

    public function __construct(private readonly PasswordResetService $resets)
    {
    }

    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(ForgotPasswordRequest $request): RedirectResponse
    {
        $message = $this->resets->forgotPassword($request->string('email'));
        $request->session()->put(self::RESET_EMAIL_KEY, trim($request->string('email')));

        return redirect()->route('password.reset')->with('status', $message);
    }

    public function showReset(Request $request): View
    {
        return view('auth.reset-password', ['email' => $request->session()->get(self::RESET_EMAIL_KEY, '')]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $message = $this->resets->resetPassword(
            $request->string('email'),
            $request->string('otp_code'),
            $request->string('new_password'),
        );
        $request->session()->forget(self::RESET_EMAIL_KEY);

        return redirect()->route('login')->with('status', $message);
    }
}
