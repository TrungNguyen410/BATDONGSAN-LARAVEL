<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\VerifyLoginOtpRequest;
use App\Services\Auth\AuthService;
use App\Services\Auth\LoginMfaService;
use App\Services\Auth\SessionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Port of AuthController login / login/verify-otp / logout. */
class LoginController extends Controller
{
    private const MFA_EMAIL_KEY = 'mfa_email';

    public function __construct(
        private readonly AuthService $auth,
        private readonly LoginMfaService $mfa,
        private readonly SessionManager $sessions,
    ) {
    }

    public function show(Request $request): View
    {
        return view('auth.login', ['homePath' => $request->user() ? $this->sessions->homePathFor($request->user()) : null]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $result = $this->auth->login($request->string('email'), $request->string('password'));
        if ($result->mfaRequired) {
            $request->session()->put(self::MFA_EMAIL_KEY, mb_strtolower(trim($request->string('email'))));

            return redirect()->route('login.mfa');
        }
        $this->sessions->start($request, $result->user);

        return redirect()->to($this->sessions->homePathFor($result->user));
    }

    public function showMfa(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::MFA_EMAIL_KEY);
        if ($email === null) {
            return redirect()->route('login');
        }

        return view('auth.mfa', ['email' => $email]);
    }

    public function verifyMfa(VerifyLoginOtpRequest $request): RedirectResponse
    {
        $user = $this->mfa->verifyOtp($request->string('email'), $request->string('otp_code'));
        $request->session()->forget(self::MFA_EMAIL_KEY);
        $this->sessions->start($request, $user);

        return redirect()->to($this->sessions->homePathFor($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->sessions->end($request);

        return redirect()->route('home');
    }
}
